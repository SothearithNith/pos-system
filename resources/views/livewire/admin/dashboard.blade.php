<div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold">Welcome, {{ auth()->user()->name_en ?? auth()->user()->username }}</h2>
        <p class="text-sm text-gray-500 mt-1">You are logged in.</p>
    </div>
</div>
