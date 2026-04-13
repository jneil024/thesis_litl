<!-- Sign up modal - Full width on large screens -->
<div id="sign-up-modal" tabindex="-1" aria-hidden="true" data-modal-backdrop="static" class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-modal md:h-full">
    <div class="relative w-full h-full max-w-7xl mx-auto md:h-auto"> <!-- max-w-7xl + mx-auto for center -->
        <!-- Modal content -->
        <div class="relative bg-white rounded-xl shadow-xl dark:bg-slate-800 overflow-hidden">
            <!-- Close Button -->
            <button type="button" class="absolute top-4 right-4 z-10 text-slate-400 bg-transparent hover:bg-slate-100 hover:text-slate-600 rounded-lg text-sm p-2 transition-all duration-200 dark:hover:bg-slate-700 dark:hover:text-white" data-modal-toggle="sign-up-modal">
                <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                </svg>
                <span class="sr-only">Close modal</span>
            </button>
            
            <!-- Modal Header -->
            <div class="px-8 pt-6 pb-4 border-b border-slate-200 dark:border-slate-700">
                <h3 class="text-2xl font-bold text-slate-900 dark:text-white text-center">Join {{ config('app.name') }}</h3>
                <p class="text-slate-600 dark:text-slate-400 text-sm text-center mt-2">Create your account to get started</p>
            </div>

            <!-- Modal Body - Minimal padding for maximum width -->
            <div class="p-4 md:p-6">
                <!-- Registration Form -->
                <div>
                    <livewire:layout.dialogs.register />
                </div>
                
                <!-- Footer Note -->
                <div class="mt-6 pt-4 border-t border-slate-200 dark:border-slate-700 text-center">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Already have an account? 
                        <a href="#" class="text-blue-600 hover:text-blue-700 font-medium dark:text-blue-400 dark:hover:text-blue-300" data-modal-toggle="sign-up-modal" data-modal-target="login-modal">Sign in here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>