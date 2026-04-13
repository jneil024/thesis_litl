<html>
 <head>
  <style>
    @view-transition { navigation: auto; }
    
    /* Ensure dropdowns appear above everything */
    .filament-forms-select-component {
        position: relative;
        z-index: 50 !important;
    }
    
    /* Filament dropdown options */
    [data-popper-placement] {
        z-index: 9999 !important;
    }
    
    /* Select dropdown container */
    .choices {
        z-index: 9999 !important;
    }
    
    /* Fix for dropdown overlap */
    .fi-dropdown-panel {
        z-index: 9999 !important;
    }
  </style>
  <script src="/_sdk/data_sdk.js" type="text/javascript"></script>
  <script src="/_sdk/element_sdk.js" type="text/javascript"></script>
  <script src="https://cdn.tailwindcss.com" type="text/javascript"></script>
 </head>
 <body>
  <x-layout>
   <x-slot name="title">
    Home page
   </x-slot>
   
   <!-- Hero Section with z-index fix -->
   <div class="w-full flex justify-center py-0 relative z-0">
    <div class="w-full max-w-full h-[200px] bg-gradient-to-br from-orange-400 via-orange-500 to-orange-600 rounded-lg flex items-center justify-center mx-4 relative overflow-hidden shadow-xl">
     <!-- Background decorative elements - non-interactive -->
     <div class="absolute inset-0 opacity-10 pointer-events-none">
      <div class="absolute top-4 left-8 w-16 h-16 bg-white rounded-full pointer-events-none"></div>
      <div class="absolute top-8 right-12 w-8 h-8 bg-white rounded-full pointer-events-none"></div>
      <div class="absolute bottom-6 left-1/4 w-12 h-12 bg-white rounded-full pointer-events-none"></div>
      <div class="absolute bottom-8 right-1/4 w-6 h-6 bg-white rounded-full pointer-events-none"></div>
     </div>
     
     <!-- Subtle pattern overlay - non-interactive -->
     <div class="absolute inset-0 opacity-5 pointer-events-none" 
          style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 20px 20px;">
     </div>
     
     <!-- Content -->
     <div class="text-center text-white relative z-10">
      <h1 class="text-2xl md:text-3xl font-bold mb-2 drop-shadow-sm">litl community hub</h1>
      <p class="text-sm text-orange-100 max-w-md mx-auto drop-shadow-sm">Connect and grow together in our community space</p>
     </div>
     
     <!-- Subtle glow effect - non-interactive -->
     <div class="absolute inset-0 bg-gradient-to-t from-black/10 to-transparent pointer-events-none"></div>
    </div>
   </div>
   
   <!-- Page content -->
   <div class="w-full flex justify-center items-center px-2 sm:px-4 py-10">
    <div class="container mx-auto flex flex-row gap-10">
     <div class="lg:flex hidden flex-col gap-10 w-1/6">
      @include('partials.home.side-menu')
     </div>
     <div class="flex flex-col lg:w-5/6 w-full relative z-10">
      <livewire:discussions />
     </div>
    </div>
   </div>
  </x-layout>
  
  <script>
    // Additional JavaScript to ensure dropdowns work properly
    document.addEventListener('DOMContentLoaded', function() {
        // Listen for dropdown openings and ensure proper z-index
        document.addEventListener('click', function(e) {
            // If clicking on a select dropdown
            if (e.target.closest('[data-filament-select]') || e.target.closest('.choices')) {
                setTimeout(() => {
                    // Find and elevate any dropdown panels
                    const dropdownPanels = document.querySelectorAll('[data-popper-placement], .choices__list--dropdown, .fi-dropdown-panel');
                    dropdownPanels.forEach(panel => {
                        panel.style.zIndex = '9999';
                    });
                }, 10);
            }
        });
    });
  </script>
  
  <script>(function(){function c(){var b=a.contentDocument||a.contentWindow.document;if(b){var d=b.createElement('script');d.innerHTML="window.__CF$cv$params={r:'99dfb07000f63d96',t:'MTc2MzA1MTc5OS4wMDAwMDA='};var a=document.createElement('script');a.nonce='';a.src='/cdn-cgi/challenge-platform/scripts/jsd/main.js';document.getElementsByTagName('head')[0].appendChild(a);";b.getElementsByTagName('head')[0].appendChild(d)}}if(document.body){var a=document.createElement('iframe');a.height=1;a.width=1;a.style.position='absolute';a.style.top=0;a.style.left=0;a.style.border='none';a.style.visibility='hidden';document.body.appendChild(a);if('loading'!==document.readyState)c();else if(window.addEventListener)document.addEventListener('DOMContentLoaded',c);else{var e=document.onreadystatechange||function(){};document.onreadystatechange=function(b){e(b);'loading'!==document.readyState&&(document.onreadystatechange=e,c())}}}})();</script>
 </body>
</html>