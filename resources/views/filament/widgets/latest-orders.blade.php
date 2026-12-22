<x-filament-widgets::widget class="fi-wi-latest-orders" wire:poll.10s>
    <div class="fi-odyssey-widget-shell">
        <div class="fi-odyssey-widget-header">
            <div>
                <h3 class="fi-odyssey-widget-title">{{ $this->getHeading() }}</h3>
                <p class="fi-odyssey-widget-subtitle">Recent customer orders with fulfilment and payment context.</p>
            </div>

            @if ($url = $this->ordersIndexUrl())
                <a href="{{ $url }}" class="fi-odyssey-widget-action">All orders</a>
            @endif
        </div>

        <div class="fi-order-cards">
            @forelse ($this->getOrders() as $order)
                @php
                    $orderUrl = $this->orderUrl($order);
                @endphp

                <article class="fi-order-card">
                    <div class="fi-order-card-top">
                        <div class="fi-order-card-ident">
                            @if ($orderUrl)
                                <a href="{{ $orderUrl }}" class="fi-order-card-number">{{ $order->order_number }}</a>
                            @else
                                <span class="fi-order-card-number">{{ $order->order_number }}</span>
                            @endif
                            <span class="fi-order-card-time">{{ $order->created_at?->diffForHumans() }}</span>
                        </div>

                        <div class="fi-order-card-badges">
                            <span @class(['fi-order-badge', $this->orderStatusClass($order->order_status)])>
                                {{ $this->formatOrderStatus($order->order_status) }}
                            </span>
                            <span @class(['fi-order-badge', $this->paymentStatusClass($order->payment_status)])>
                                {{ ucfirst($order->payment_status) }}
                            </span>
                        </div>
                    </div>

                    <div class="fi-order-card-body">
                        <div class="fi-order-card-grid">
                            <div class="fi-order-card-field">
                                <span class="fi-order-card-label">Customer</span>
                                <span class="fi-order-card-value">{{ $order->user?->name ?? 'Guest' }}</span>
                                @if ($order->user?->phone)
                                    <span class="fi-order-card-meta">{{ $order->user->phone }}</span>
                                @endif
                            </div>

                            <div class="fi-order-card-field">
                                <span class="fi-order-card-label">Delivery</span>
                                <span class="fi-order-card-value">
                                    {{ $order->delivery_area ?: ($order->delivery_zone_name ?: '—') }}
                                </span>
                                @if ($order->delivery_address)
                                    <span class="fi-order-card-meta">{{ $order->delivery_address }}</span>
                                @endif
                            </div>

                            <div class="fi-order-card-field fi-order-card-field--wide">
                                <span class="fi-order-card-label">Items</span>
                                <span class="fi-order-card-value">{{ $this->itemsSummary($order) }}</span>
                                <span class="fi-order-card-meta">
                                    {{ $order->items->sum('quantity') }} bottle(s) · {{ $order->items->count() }} line(s)
                                </span>
                            </div>
                        </div>

                        <div class="fi-order-card-totals">
                            <div class="fi-order-total-line">
                                <span>Subtotal</span>
                                <span>{{ \App\Support\Currency::format($order->subtotal) }}</span>
                            </div>
                            @if ((float) $order->discount > 0)
                                <div class="fi-order-total-line">
                                    <span>Discount</span>
                                    <span>− {{ \App\Support\Currency::format($order->discount) }}</span>
                                </div>
                            @endif
                            <div class="fi-order-total-line">
                                <span>Delivery</span>
                                <span>{{ \App\Support\Currency::format($order->delivery_fee) }}</span>
                            </div>
                            @if ((float) $order->vat_amount > 0)
                                <div class="fi-order-total-line">
                                    <span>VAT</span>
                                    <span>{{ \App\Support\Currency::format($order->vat_amount) }}</span>
                                </div>
                            @endif
                            <div class="fi-order-total-line fi-order-total-line--grand">
                                <span>Total</span>
                                <span>{{ \App\Support\Currency::format($order->total_amount) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="fi-order-card-footer">
                        <div class="fi-order-card-footer-meta">
                            @if ($method = $this->latestPaymentMethod($order))
                                <span>{{ $method }}</span>
                            @endif
                            @if ($order->delivery_date)
                                <span>Delivery {{ $order->delivery_date->format('d M Y') }}</span>
                            @endif
                        </div>

                        @if ($orderUrl)
                            <a href="{{ $orderUrl }}" class="fi-order-card-link">View order →</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="fi-order-cards-empty">
                    <p>No orders yet.</p>
                    <span>New customer orders will appear here.</span>
                </div>
            @endforelse
        </div>
    </div>
</x-filament-widgets::widget>
