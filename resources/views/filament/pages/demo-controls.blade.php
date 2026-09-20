<x-filament-panels::page>
    <div class="space-y-6" dir="rtl">
        <div class="p-4 rounded-2xl bg-amber-950/40 border border-amber-800/60 text-amber-300 text-xs leading-relaxed">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <x-heroicon-o-shield-exclamation class="w-4 h-4 text-amber-400" />
                <span>مركز المحاكاة والتحكم بالبيئة التجريبية (Demo Simulation Hub)</span>
            </div>
            تتيح لك هذه الصفحة تغيير سيناريوهات الموردين اللحظية (نجاح، بطء، استنزاف مخزون، انقطاع شبكة، فصل قاطع الدائرة) لاختبار نظام التوجيه الذكي ومطابقة العمليات دون الحاجة للتعديل اليدوي في قاعدة البيانات.
        </div>

        @foreach ($this->getProviders() as $provider)
            <div class="p-5 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-primary-500/10 text-primary-600 dark:text-primary-400 flex items-center justify-center font-black">
                            {{ $provider->code }}
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ $provider->name }}</h3>
                            <div class="text-xs text-gray-500 font-mono">البيئة: {{ $provider->environment->value }} • الأولوية: {{ $provider->manual_priority }}</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        @php $circuitState = $this->getCircuitState($provider); @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold font-mono {{ $circuitState === 'closed' ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-400' }}">
                            Circuit: {{ strtoupper($circuitState) }}
                        </span>

                        <button
                            wire:click="toggleCircuit('{{ $provider->id }}')"
                            type="button"
                            class="px-3 py-1.5 text-xs font-bold rounded-lg border {{ $circuitState === 'closed' ? 'border-red-300 text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-950' : 'border-green-300 text-green-600 hover:bg-green-50 dark:border-green-800 dark:text-green-400 dark:hover:bg-green-950' }} transition"
                        >
                            {{ $circuitState === 'closed' ? 'فصل القاطع (Trip to OPEN)' : 'إعادة التوصيل (Reset to CLOSED)' }}
                        </button>
                    </div>
                </div>

                {{-- Product Mappings for this Provider --}}
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-gray-700 dark:text-gray-300">المنتجات المرتبطة ومحاكاة السيناريو:</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($provider->providerProducts as $pp)
                            @php
                                $currentScenario = $pp->provider_metadata['demo_scenario'] ?? 'NORMAL_SUCCESS';
                            @endphp
                            <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/60 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">{{ $pp->product?->name_ar }}</span>
                                    <span class="text-[10px] font-mono text-gray-500">{{ $pp->provider_sku }}</span>
                                </div>

                                <div class="flex items-center justify-between gap-2 pt-1 text-xs">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-gray-500">التكلفة:</span>
                                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ number_format((float) $pp->provider_cost, 2) }} {{ $pp->cost_currency }}</span>
                                    </div>

                                    <button
                                        wire:click="toggleStock('{{ $pp->id }}')"
                                        type="button"
                                        class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $pp->available ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-400' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-400' }}"
                                    >
                                        {{ $pp->available ? '✓ متوفر' : '✗ نفد المخزون' }}
                                    </button>
                                </div>

                                <div class="pt-1">
                                    <label class="block text-[10px] text-gray-500 mb-1">السيناريو المحاكى:</label>
                                    <select
                                        wire:change="setScenario('{{ $pp->id }}', $event.target.value)"
                                        class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white py-1 px-2 focus:ring-primary-500 focus:border-primary-500"
                                    >
                                        <option value="NORMAL_SUCCESS" @selected($currentScenario === 'NORMAL_SUCCESS')>نجاح فوري طبيعي (NORMAL_SUCCESS)</option>
                                        <option value="SLOW_SUCCESS" @selected($currentScenario === 'SLOW_SUCCESS')>نجاح بطيء مع تأخير (SLOW_SUCCESS)</option>
                                        <option value="PENDING_THEN_SUCCESS" @selected($currentScenario === 'PENDING_THEN_SUCCESS')>معلق ثم نجاح بالمطابقة (PENDING_THEN_SUCCESS)</option>
                                        <option value="OUT_OF_STOCK" @selected($currentScenario === 'OUT_OF_STOCK')>نفاد المخزون وتجاوز للمورد التالي (OUT_OF_STOCK)</option>
                                        <option value="CONFIRMED_FAILURE" @selected($currentScenario === 'CONFIRMED_FAILURE')>فشل مؤكد من المورد (CONFIRMED_FAILURE)</option>
                                        <option value="TIMEOUT_UNKNOWN" @selected($currentScenario === 'TIMEOUT_UNKNOWN')>انقطاع شبكة وحالة مجهولة (TIMEOUT_UNKNOWN)</option>
                                        <option value="PROVIDER_UNAVAILABLE" @selected($currentScenario === 'PROVIDER_UNAVAILABLE')>المورد غير متاح مؤقتاً (PROVIDER_UNAVAILABLE)</option>
                                    </select>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
