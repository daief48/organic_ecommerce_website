@php
    // the usual road of an order: status => [icon, message to the customer]
    $journey = [
        'pending' => ['bag', 'আপনার অর্ডার পেয়েছি। শিগগিরই যাচাই করা হবে।'],
        'confirmed' => ['check', 'অর্ডার যাচাই ও নিশ্চিত করা হয়েছে।'],
        'packing' => ['box', 'আপনার পণ্য যত্ন করে প্যাকেট করা হচ্ছে।'],
        'out_for_delivery' => ['truck', 'পণ্য এখন আপনার ঠিকানার পথে।'],
        'completed' => ['home', 'অর্ডার পৌঁছে গেছে। ধন্যবাদ!'],
    ];
    $cancelled = $order && $order->status === 'cancelled';
    $position = $order && ! $cancelled ? array_search($order->status, array_keys($journey), true) : 0;
    [$heroIcon, $message] = $cancelled ? ['close', 'এই অর্ডারটি বাতিল করা হয়েছে।'] : $journey[array_keys($journey)[$position]];
@endphp
<x-layouts.store title="অর্ডার ট্র্যাক">
    {{-- Hero --}}
    <section class="hero-forest relative overflow-hidden text-white">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="8" />
        @foreach ([['left-[8%] top-[20%]', 'size-10', 14, -3], ['right-[12%] top-[14%]', 'size-8', 17, -8]] as [$spot, $size, $seconds, $delay])
            <div class="bee-wander pointer-events-none absolute z-10 hidden sm:block {{ $spot }}" style="animation-duration: {{ $seconds }}s; animation-delay: {{ $delay }}s" aria-hidden="true"><x-bee :class="$size" /></div>
        @endforeach
        <div class="rise container-page relative pb-28 pt-12 text-center sm:pt-16">
            <p class="eyebrow !text-sun-300">অর্ডার কোথায়?</p>
            <h1 class="mt-5 font-display text-3xl leading-snug sm:text-5xl sm:leading-snug">অর্ডার <span class="text-shimmer">ট্র্যাক করুন</span></h1>
            <p class="mx-auto mt-3 max-w-xl text-leaf-100/80 sm:text-lg">অর্ডার নম্বর ও অর্ডারে দেওয়া মোবাইল নম্বর লিখুন।</p>
        </div>
        {{-- a delivery van driving along the bottom of the banner --}}
        <div class="pointer-events-none absolute inset-x-0 bottom-9 h-8" aria-hidden="true">
            <div class="step-path absolute inset-x-0 bottom-0 opacity-50"></div>
            <span class="drive absolute bottom-1 text-sun-300"><x-icon name="truck" class="size-8" /></span>
        </div>
    </section>

    <div class="container-page relative z-10 -mt-8 max-w-4xl">
        {{-- Search --}}
        <form method="GET" action="{{ route('track.index') }}" class="grid gap-4 rounded-[2rem] bg-white p-5 shadow-lift sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:p-7">
            <div>
                <label for="order_number" class="label">অর্ডার নম্বর</label>
                <input id="order_number" name="order_number" value="{{ $number }}" required maxlength="30" class="input font-mono uppercase" placeholder="IM1001ABCD">
            </div>
            <div>
                <label for="phone" class="label">মোবাইল নম্বর</label>
                <input id="phone" type="tel" name="phone" value="{{ $phone }}" required maxlength="20" class="input" placeholder="01XXXXXXXXX">
            </div>
            <button class="btn btn-primary btn-lg"><x-icon name="search" class="size-4" /> খুঁজুন</button>
        </form>

        @if ($incomplete)
            <p class="mt-4 rounded-2xl bg-clay-100 px-5 py-3 text-center text-sm font-semibold text-clay-600" role="alert">অর্ডার নম্বর ও মোবাইল নম্বর দুটিই দিন।</p>
        @endif

        @if ($searched && ! $order)
            <div class="card card-body mt-8 py-10 text-center" role="alert">
                <span class="mx-auto grid size-20 place-items-center rounded-full bg-clay-100 text-clay-600"><x-icon name="search" class="size-9" /></span>
                <p class="mt-4 font-display text-xl text-clay-600">কোনো অর্ডার পাওয়া যায়নি।</p>
                <p class="mt-1 text-sm text-ink/60">অর্ডার নম্বর ও মোবাইল নম্বর মিলিয়ে আবার চেষ্টা করুন।</p>
                <a href="{{ route('contact') }}" class="btn btn-outline btn-sm mx-auto mt-5">সাহায্য দরকার? যোগাযোগ করুন</a>
            </div>
        @elseif ($order)
            {{-- Where the order is now --}}
            <section data-reveal class="mt-8 overflow-hidden rounded-[2rem] bg-white shadow-lift">
                <div class="flex flex-wrap items-center gap-4 p-5 text-white sm:p-7 {{ $cancelled ? 'bg-clay-600' : 'hero-forest' }}">
                    <span class="pop grid size-16 shrink-0 place-items-center rounded-2xl {{ $cancelled ? 'bg-white text-clay-600' : 'bg-sun-400 text-leaf-900' }}"><x-icon :name="$heroIcon" class="size-8" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-2xl leading-snug">{{ $order->status_label }}</p>
                        <p class="text-sm text-white/80">{{ $message }}</p>
                    </div>
                    <div class="w-full rounded-2xl bg-white/10 px-4 py-3 sm:w-auto sm:text-right">
                        <h2 class="font-mono text-lg">{{ $order->order_number }}</h2>
                        <p class="text-xs text-white/70">{{ bn_date($order->created_at, true) }}</p>
                    </div>
                </div>

                @unless ($cancelled)
                    <ol class="relative grid grid-cols-5 px-2 pb-5 pt-7 sm:px-5" aria-label="অর্ডারের অগ্রগতি">
                        {{-- track from the first icon's centre to the last one's --}}
                        <li class="absolute left-[10%] right-[10%] top-[3.1rem] h-1.5 rounded-full bg-leaf-100 sm:top-[3.25rem]" aria-hidden="true">
                            <span class="grow-x block h-full rounded-full bg-gradient-to-r from-leaf-500 to-sun-400" style="width: {{ $position / 4 * 100 }}%"></span>
                        </li>
                        @foreach ($journey as $status => [$icon])
                            @php $i = $loop->index; @endphp
                            <li class="relative flex flex-col items-center text-center" @if ($i === $position) aria-current="step" @endif>
                                <span class="grid size-12 place-items-center rounded-full border-4 border-white shadow-soft sm:size-14 {{ $i < $position ? 'bg-leaf-600 text-white' : ($i === $position ? 'beacon bg-sun-400 text-leaf-900' : 'bg-leaf-50 text-leaf-300') }}">
                                    <x-icon :name="$i < $position ? 'check' : $icon" class="size-5 sm:size-6" />
                                </span>
                                <span class="mt-2 text-[11px] font-semibold leading-snug sm:text-sm {{ $i <= $position ? 'text-leaf-900' : 'text-ink/40' }}">{{ \App\Models\Order::STATUSES[$status] }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endunless

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-leaf-100 px-5 py-4 text-sm sm:px-7">
                    <p>পেমেন্ট: <strong>{{ $order->payment_method_label }}</strong> <x-status-badge :status="$order->payment_status" class="ml-1" /></p>
                    @if ($order->advance_amount > 0)
                        <p>অগ্রিম: <strong>{{ money($order->advance_amount) }}</strong> <span class="badge {{ $order->advance_verified_at ? 'badge-green' : 'badge-yellow' }} ml-1">{{ $order->advance_verified_at ? 'যাচাই হয়েছে' : 'যাচাই বাকি' }}</span></p>
                        @unless ($cancelled)<p>বাকি দিতে হবে: <strong>{{ money($order->amount_due) }}</strong></p>@endunless
                    @endif
                    @if ($order->courier_name)
                        <p>কুরিয়ার: <strong>{{ $order->courier_name }}</strong></p>
                    @endif
                </div>
            </section>

            <div class="mt-6 grid items-start gap-6 md:grid-cols-2">
                <div class="card card-body">
                    <h2 class="mb-5 font-display text-xl text-leaf-900">অর্ডারের ইতিহাস</h2>
                    @include('shop.partials.timeline')
                </div>
                <div class="card card-body">
                    <h2 class="font-display text-xl text-leaf-900">পণ্যসমূহ</h2>
                    @include('shop.partials.order-items')
                </div>
            </div>
        @else
            {{-- Nothing searched yet: say where the number is --}}
            <section class="pt-16">
                <div class="text-center">
                    <p class="eyebrow">সাহায্য</p>
                    <h2 class="section-title mt-2">অর্ডার নম্বর কোথায় পাবেন?</h2>
                </div>
                <div class="mt-9 grid gap-4 sm:grid-cols-3">
                    @foreach ([
                        ['check', 'অর্ডার সম্পন্নের পাতা', 'অর্ডার দেওয়ার পরপরই যে পাতা আসে, সেখানে নম্বরটি লেখা থাকে।'],
                        ['user', 'আমার অ্যাকাউন্ট', 'লগইন করে অর্ডার দিলে “আমার অর্ডার” তালিকায় সব নম্বর পাবেন।'],
                        ['phone', 'আমাদের ফোন করুন', 'নম্বর খুঁজে না পেলে অর্ডারে দেওয়া মোবাইল থেকে যোগাযোগ করুন।'],
                    ] as [$icon, $title, $text])
                        <div data-reveal class="group rounded-3xl border border-leaf-100 bg-white px-5 py-7 text-center shadow-soft transition duration-300 hover:-translate-y-2 hover:border-leaf-300 hover:shadow-lift">
                            <span class="hexagon mx-auto grid h-16 w-14 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 text-white transition duration-500 group-hover:from-sun-400 group-hover:to-sun-600"><x-icon :name="$icon" class="size-6" /></span>
                            <h3 class="mt-4 text-base text-leaf-900">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink/60">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
                <div class="mt-8 text-center">
                    @auth
                        <a href="{{ route('account.index') }}" class="btn btn-outline"><x-icon name="user" class="size-4" /> আমার অর্ডার দেখুন</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline"><x-icon name="user" class="size-4" /> লগইন করে অর্ডার দেখুন</a>
                    @endauth
                </div>
            </section>
        @endif
    </div>
</x-layouts.store>
