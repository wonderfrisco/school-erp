<div class="bg-white rounded-2xl border border-gray-200 p-4">
    <div class="flex items-center">
        @foreach(['Personal Info','Guardian Info','Health Info','Documents'] as $i => $label)
        <div class="flex items-center {{ $i < 3 ? 'flex-1' : '' }}">
            <div class="flex flex-col items-center">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold
                    {{ $i + 1 < $current ? 'bg-green-500 text-white' : ($i + 1 === $current ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-400') }}">
                    {{ $i + 1 < $current ? '✓' : ($i + 1) }}
                </div>
                <span class="text-xs mt-1 whitespace-nowrap {{ $i + 1 === $current ? 'text-primary-600 font-medium' : 'text-gray-400' }}">
                    {{ $label }}
                </span>
            </div>
            @if($i < 3)
            <div class="flex-1 h-0.5 {{ $i + 1 < $current ? 'bg-green-400' : 'bg-gray-200' }} mx-2 mb-5"></div>
            @endif
        </div>
        @endforeach
    </div>
</div>
