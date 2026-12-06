{{-- Confirmación y seguimiento del pedido — Stitch 07 (RF-CHK-08, RF-CLI-01, RF-CLI-03) --}}
<x-layouts.store :title="__('Pedido :code', ['code' => $order->code])" :back="true">
    <livewire:storefront.order-tracking :order="$order" />
</x-layouts.store>
