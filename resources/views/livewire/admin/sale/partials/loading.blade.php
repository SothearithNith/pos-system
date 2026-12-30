{{-- same pattern as the purchases page --}}
<x-busy target="hold,complete,goToPayment,saveQuotation,checkout,save,addCombo,__dispatch" />
<div wire:loading.delay.short class="pointer-events-none fixed inset-x-0 top-0 z-[60] h-0.5 animate-pulse bg-indigo-500">
</div>
