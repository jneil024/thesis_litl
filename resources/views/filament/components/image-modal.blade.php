<div class="p-4 text-center">
    @if($imagePath && Storage::disk('public')->exists($imagePath))
        <div class="mb-4">
            <img 
                src="{{ Storage::disk('public')->url($imagePath) }}" 
                alt="Student ID Picture" 
                class="max-w-full h-auto mx-auto rounded-lg shadow-md max-h-96"
                onerror="this.style.display='none'; document.getElementById('error-message').style.display='block';"
            >
        </div>
        <div class="mt-4">
            <a 
                href="{{ Storage::disk('public')->url($imagePath) }}" 
                target="_blank" 
                class="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 text-sm font-medium transition-colors"
            >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                Open Full Size in New Tab
            </a>
        </div>
        <div id="error-message" class="hidden py-8">
            <svg class="mx-auto h-12 w-12 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Error loading image</h3>
            <p class="mt-1 text-sm text-gray-500">The student ID picture could not be loaded.</p>
        </div>
    @else
        <div class="py-8">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">No picture</h3>
            <p class="mt-1 text-sm text-gray-500">No student ID picture has been uploaded.</p>
        </div>
    @endif
</div>