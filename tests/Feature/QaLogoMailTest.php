<?php

namespace Tests\Feature;

use App\Mail\OrderStatusMail;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\Logo;
use App\Services\OrderService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class QaLogoMailTest extends TestCase
{
    use RefreshDatabase;

    private string $public;

    private string $realLogoHash;

    protected function setUp(): void
    {
        parent::setUp();
        // the real public/images/logo.png must never be touched: redirect public_path() before anything runs
        $real = public_path('images/logo.png');
        $this->realLogoHash = is_file($real) ? sha1_file($real) : '';
        $this->public = storage_path('framework/testing/qa-logo-'.uniqid());
        File::ensureDirectoryExists($this->public.'/src');
        $this->app->usePublicPath($this->public);

        $this->withoutVite();
        $this->seed();
        Setting::put('advance_cod_above', '0');
    }

    protected function tearDown(): void
    {
        $real = base_path('public/images/logo.png');
        $hash = is_file($real) ? sha1_file($real) : '';
        File::deleteDirectory($this->public);
        $this->assertSame($this->realLogoHash, $hash, 'the real logo was modified');

        parent::tearDown();
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /* ---------- logo ---------- */

    /** @param array{int,int,int,int} $background r, g, b, alpha (127 = transparent) */
    private function picture(int $width, int $height, array $background, ?array $ink = null, ?array $box = null, string $type = 'png'): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, ...$background));
        if ($ink) {
            $box ??= [(int) ($width / 4), (int) ($height / 4), (int) ($width * 3 / 4), (int) ($height * 3 / 4)];
            imagefilledrectangle($image, $box[0], $box[1], $box[2], $box[3], imagecolorallocatealpha($image, $ink[0], $ink[1], $ink[2], 0));
        }
        $path = $this->public.'/src/'.uniqid().'.'.$type;
        match ($type) {
            'png' => imagepng($image, $path),
            'jpg' => imagejpeg($image, $path, 90),
            'webp' => imagewebp($image, $path, 90),
        };

        return $path;
    }

    private function installed(): \GdImage
    {
        return imagecreatefrompng($this->public.'/images/logo.png');
    }

    /** GD alpha of a pixel: 0 opaque, 127 transparent. */
    private function alpha(\GdImage $image, int $x, int $y): int
    {
        return (imagecolorat($image, $x, $y) >> 24) & 0x7F;
    }

    private function upload(UploadedFile $file)
    {
        $this->actingAs(User::where('phone', '01700000001')->firstOrFail());

        return $this->from(route('admin.settings.edit'))->put(route('admin.settings.update'), ['shop_name' => 'দোকান', 'logo' => $file]);
    }

    public function test_png_jpg_and_webp_with_white_backgrounds_are_trimmed_and_made_transparent(): void
    {
        foreach (['png', 'jpg', 'webp'] as $type) {
            $source = $this->picture(400, 400, [255, 255, 255, 0], [29, 77, 40], [100, 150, 299, 249], $type);
            $this->upload(new UploadedFile($source, "brand.$type", null, null, true))->assertSessionHas('success');

            $logo = $this->installed();
            $this->assertEqualsWithDelta(212, imagesx($logo), 6, $type);
            $this->assertEqualsWithDelta(112, imagesy($logo), 6, $type);
            $this->assertSame(127, $this->alpha($logo, 0, 0), $type);
            $this->assertSame(0, $this->alpha($logo, 106, 56), $type);
        }
    }

    public function test_transparent_background_stays_transparent_after_scaling(): void
    {
        Logo::install($this->picture(2000, 1000, [0, 0, 0, 127], [29, 77, 40]));

        $logo = $this->installed();
        $this->assertSame(700, imagesx($logo));
        $this->assertSame(127, $this->alpha($logo, 0, 0));
        $this->assertSame(0, $this->alpha($logo, 350, (int) (imagesy($logo) / 2)));
    }

    public function test_transparent_pixels_that_carry_a_light_colour_do_not_turn_into_a_haze(): void
    {
        Logo::install($this->picture(300, 200, [240, 240, 240, 127], [29, 77, 40]));

        $this->assertSame(127, $this->alpha($this->installed(), 0, 0));
    }

    public function test_white_artwork_on_a_transparent_background_is_not_erased(): void
    {
        Logo::install($this->picture(300, 200, [255, 255, 255, 127], [255, 255, 255], [100, 50, 199, 149]));

        $logo = $this->installed();
        $this->assertSame(0, $this->alpha($logo, (int) (imagesx($logo) / 2), (int) (imagesy($logo) / 2)));
        $this->assertLessThan(120, imagesx($logo), 'transparent margin is trimmed');
    }

    public function test_a_blank_image_is_refused_and_the_old_logo_survives(): void
    {
        Logo::install($this->picture(200, 100, [255, 255, 255, 0], [29, 77, 40]));
        $before = sha1_file($this->public.'/images/logo.png');

        foreach ([[255, 255, 255, 0], [0, 0, 0, 127]] as $background) {
            $this->upload(new UploadedFile($this->picture(200, 100, $background), 'blank.png', null, null, true))
                ->assertRedirect(route('admin.settings.edit'))->assertSessionHas('error');
            $this->assertSame($before, sha1_file($this->public.'/images/logo.png'));
        }
    }

    public function test_very_wide_and_tiny_images_do_not_crash(): void
    {
        // scaling 3000x2 to 700 wide would give a height below one pixel
        Logo::install($this->picture(3000, 2, [29, 77, 40, 0]));
        $this->assertSame([700, 1], [imagesx($this->installed()), imagesy($this->installed())]);

        Logo::install($this->picture(1, 1, [29, 77, 40, 0]));
        $this->assertSame([1, 1], [imagesx($this->installed()), imagesy($this->installed())]);

        Logo::install($this->picture(2, 3000, [29, 77, 40, 0]));
        $this->assertSame(2, imagesx($this->installed()));
    }

    public function test_the_last_row_and_column_of_a_small_logo_are_not_cut_off(): void
    {
        // ink covers x 3..8, y 3..8
        Logo::install($this->picture(12, 12, [255, 255, 255, 0], [29, 77, 40], [3, 3, 8, 8]));

        $logo = $this->installed();
        $ink = 0;
        for ($y = 0; $y < imagesy($logo); $y++) {
            for ($x = 0; $x < imagesx($logo); $x++) {
                $ink += $this->alpha($logo, $x, $y) === 0 ? 1 : 0;
            }
        }
        $this->assertSame(36, $ink);
    }

    public function test_huge_corrupt_and_disguised_files_are_rejected(): void
    {
        Logo::install($this->picture(200, 100, [255, 255, 255, 0], [29, 77, 40]));
        $before = sha1_file($this->public.'/images/logo.png');
        $good = file_get_contents($this->picture(200, 100, [255, 255, 255, 0], [29, 77, 40]));

        $this->upload(UploadedFile::fake()->image('big.png', 3001, 10))->assertSessionHasErrors('logo');
        $this->upload(UploadedFile::fake()->createWithContent('shell.png', '<?php echo 1;'))->assertSessionHasErrors('logo');
        $this->upload(UploadedFile::fake()->createWithContent('vector.png', '<svg xmlns="http://www.w3.org/2000/svg"/>'))->assertSessionHasErrors('logo');
        $this->upload(UploadedFile::fake()->image('anim.gif', 20, 20))->assertSessionHasErrors('logo');
        $this->upload(UploadedFile::fake()->image('heavy.png', 20, 20)->size(5000))->assertSessionHasErrors('logo');
        // a valid header with a cut off body passes validation and must fail in the installer
        $response = $this->upload(UploadedFile::fake()->createWithContent('cut.png', substr($good, 0, 60)));
        $this->assertTrue(session()->has('error') || session()->has('errors'));
        $response->assertRedirect(route('admin.settings.edit'));

        $this->assertSame($before, sha1_file($this->public.'/images/logo.png'));
    }

    public function test_header_invoice_and_error_pages_use_the_new_logo_even_over_another_extension(): void
    {
        File::ensureDirectoryExists($this->public.'/images');
        copy($this->picture(100, 50, [10, 10, 10, 0], null, null, 'jpg'), $this->public.'/images/logo.jpg');
        $this->assertStringContainsString('images/logo.jpg?v=', logo_url());

        $this->upload(new UploadedFile($this->picture(200, 100, [255, 255, 255, 0], [29, 77, 40], null, 'webp'), 'new.webp', null, null, true))
            ->assertSessionHas('success');
        $url = logo_url();
        $this->assertStringContainsString('images/logo.png?v=', $url);

        $order = $this->order();
        $this->get(route('home'))->assertOk()->assertSee($url, false)->assertDontSee('logo.jpg', false);
        $this->get(route('admin.orders.invoice', $order))->assertOk()->assertSee($url, false);
        $this->get('/no-such-page')->assertNotFound()->assertSee($url, false);
        foreach (['403', '419', '429', '500'] as $code) {
            $this->assertStringContainsString($url, view("errors.$code")->render(), $code);
        }
    }

    public function test_logo_command_reports_an_unreadable_file(): void
    {
        $this->artisan('shop:logo', ['path' => $this->public.'/missing.png'])->assertExitCode(1);
        $this->assertFileDoesNotExist($this->public.'/images/logo.png');
    }

    /* ---------- e-mail ---------- */

    private function order(array $overrides = []): Order
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('slug', 'sundarban-honey'))->firstOrFail();
        $variant->update(['stock' => 20, 'price' => 600]);
        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), $overrides + [
            'customer_name' => 'করিম',
            'phone' => '01812345678',
            'email' => 'karim@example.com',
            'address' => 'বাড়ি ১, রোড ২, মিরপুর, ঢাকা',
            'delivery_zone_id' => DeliveryZone::where('fee', 60)->value('id'),
            'payment_method' => 'cod',
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    /** @return \Symfony\Component\Mime\Email[] */
    private function sent(): array
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()->map(fn ($m) => $m->getOriginalMessage())->all();
    }

    public function test_every_status_sends_one_mail_with_matching_subject_and_amounts(): void
    {
        config(['mail.from.address' => 'shop@example.com', 'mail.from.name' => 'ইমায়রা ফার্ম']);
        $order = $this->order();
        $service = app(OrderService::class);
        foreach (['confirmed', 'packing', 'out_for_delivery', 'completed'] as $status) {
            $service->changeStatus($order, $status);
        }
        $service->changeStatus($this->order(), 'cancelled', cancelReason: 'other');

        $sent = $this->sent();
        $this->assertCount(7, $sent);
        $statuses = ['pending', 'confirmed', 'packing', 'out_for_delivery', 'completed', 'pending', 'cancelled'];
        foreach ($sent as $i => $mail) {
            $this->assertStringContainsString(' — '.Order::STATUSES[$statuses[$i]], $mail->getSubject());
            $this->assertSame('karim@example.com', $mail->getTo()[0]->getAddress());
            $this->assertSame('shop@example.com', $mail->getFrom()[0]->getAddress());
            $this->assertSame('ইমায়রা ফার্ম', $mail->getFrom()[0]->getName());
            $this->assertSame('utf-8', $mail->getHtmlCharset());
            $this->assertStringContainsString(money($order->total), $mail->getHtmlBody());
            $this->assertStringNotContainsString('অগ্রিম', $mail->getHtmlBody());
        }
    }

    public function test_advance_lines_before_and_after_verification_and_after_cancel(): void
    {
        $order = $this->order();
        $order->update(['advance_amount' => 60, 'advance_method' => 'bkash']);

        $html = (new OrderStatusMail($order))->render();
        $this->assertStringContainsString('যাচাই বাকি', $html);
        $this->assertStringContainsString('বাকি দিতে হবে: <strong>'.money($order->total), $html);

        $order->update(['advance_verified_at' => now()]);
        $html = (new OrderStatusMail($order))->render();
        $this->assertStringContainsString('যাচাই হয়েছে', $html);
        $this->assertStringContainsString('বাকি দিতে হবে: <strong>'.money($order->total - 60), $html);

        $order->update(['status' => 'cancelled']);
        $this->assertStringNotContainsString('বাকি দিতে হবে', (new OrderStatusMail($order))->render());
    }

    public function test_header_injection_and_markup_in_customer_data(): void
    {
        $this->order(['customer_name' => "করিম\r\nBcc: evil@example.net\r\n<a href=\"http://evil\">x</a>"]);
        $mail = $this->sent()[0];
        $this->assertSame([], $mail->getBcc());
        $this->assertStringNotContainsString('evil', $mail->getPreparedHeaders()->toString());
        $this->assertStringNotContainsString('<a href', $mail->getHtmlBody());

        $count = Order::count();
        foreach (["a@example.com\r\nBcc: evil@example.net", 'a@example.com, evil@example.net', 'Evil <evil@example.net>'] as $email) {
            $variant = ProductVariant::where('stock', '>', 0)->firstOrFail();
            $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 1]);
            $this->post(route('checkout.store'), ['customer_name' => 'x', 'phone' => '01812345679', 'email' => $email,
                'address' => 'বাড়ি ১, রোড ২, মিরপুর, ঢাকা', 'delivery_zone_id' => DeliveryZone::value('id'), 'payment_method' => 'cod',
            ])->assertSessionHasErrors('email');
        }
        $this->assertSame($count, Order::count());
    }

    private function useSmtp(int $port): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.username' => null, 'mail.mailers.smtp.password' => null, 'mail.mailers.smtp.scheme' => null]);
        Mail::purge('smtp');
    }

    public function test_smtp_has_a_short_timeout_by_default(): void
    {
        $this->assertNotNull(config('mail.mailers.smtp.timeout'), 'without it PHP waits default_socket_timeout (60 s)');
        $this->assertLessThanOrEqual(15, config('mail.mailers.smtp.timeout'));
    }

    public function test_a_silent_smtp_server_does_not_break_or_hang_checkout(): void
    {
        // listens but never greets
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $this->useSmtp((int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1));
        config(['mail.mailers.smtp.timeout' => 1]);

        $started = microtime(true);
        $order = $this->order();
        $this->assertLessThan(8, microtime(true) - $started);
        $this->assertSame('pending', $order->status);
        $this->get(route('checkout.success', $order))->assertOk();
        fclose($server);
    }

    public function test_a_refused_connection_does_not_break_checkout_or_status_change(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
        fclose($server);
        $this->useSmtp($port);
        config(['mail.mailers.smtp.timeout' => 1]);

        $order = $this->order();
        app(OrderService::class)->changeStatus($order, 'confirmed');
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_test_mail_command_sends_one_message(): void
    {
        $this->artisan('shop:test-mail', ['address' => 'owner@example.com'])->assertExitCode(0);

        $this->assertCount(1, $this->sent());
        $this->assertSame('owner@example.com', $this->sent()[0]->getTo()[0]->getAddress());
    }

    public function test_test_mail_command_refuses_a_bad_address_and_reports_failure(): void
    {
        $this->artisan('shop:test-mail', ['address' => 'a@example.com, b@example.com'])->assertExitCode(1);
        $this->assertCount(0, $this->sent());

        $server = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
        fclose($server);
        $this->useSmtp($port);
        $this->artisan('shop:test-mail', ['address' => 'owner@example.com'])
            ->expectsOutputToContain('পাঠানো যায়নি')->assertExitCode(1);
    }

    public function test_test_mail_command_warns_that_the_log_mailer_sends_nothing(): void
    {
        config(['mail.default' => 'log']);
        $this->artisan('shop:test-mail', ['address' => 'owner@example.com'])
            ->expectsOutputToContain('আসলে পাঠানো হয়নি')->assertExitCode(1);
    }
}
