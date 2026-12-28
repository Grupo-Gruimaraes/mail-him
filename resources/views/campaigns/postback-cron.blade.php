<x-app-layout>
    <x-slot name="header" class="justify-between">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Iniciar Postbacks') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form action="/campaigns-postback-cron" method="post" class="space-y-4">
                        @csrf
                        <div class="flex flex-col justify-start">
                            <x-input-label for="campaign_id" :value="__('Selecione a Campanha')" />
                            <select id="campaign_id" name="campaign_id" class="block mt-1 w-full rounded-md border-gray-300 shadow-sm">
                                @foreach($campaigns as $campaign)
                                    <option value="{{ $campaign->id }}" {{ $campaign->id == $selectedCampaign->id ? 'selected' : '' }}>
                                        {{ $campaign->name}}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <x-input-error :messages="$errors->get('campaign_id')" class="mt-2" />

                        @php($timezone = config('app.display_timezone'))
                        <div class="flex flex-col justify-start mt-4">
                            <x-input-label for="starts_at" :value="__('Início (opcional)')" />
                            <x-text-input id="starts_at" class="block mt-1 w-full" type="datetime-local" name="starts_at" :value="old('starts_at', $selectedCampaign->starts_at?->setTimezone($timezone)->format('Y-m-d\TH:i'))" />
                            <p class="mt-1 text-sm text-gray-500">Em branco, começa agora.</p>
                        </div>

                        <div class="flex flex-col justify-start mt-4">
                            <x-input-label for="ends_at" :value="__('Término (opcional)')" />
                            <x-text-input id="ends_at" class="block mt-1 w-full" type="datetime-local" name="ends_at" :value="old('ends_at', $selectedCampaign->ends_at?->setTimezone($timezone)->format('Y-m-d\TH:i'))" />
                            <p class="mt-1 text-sm text-gray-500">No horário de término o envio para, mesmo que ainda tenha leads.</p>
                            <x-input-error :messages="$errors->get('ends_at')" class="mt-2" />
                        </div>

                        @php($rate = ['count' => old('postback_count', $selectedCampaign->postback_count) ?? '', 'frequency' => old('postback_frequency', $selectedCampaign->postback_frequency) ?? 'minute'])
                        @php($savedWindows = session()->hasOldInput() ? old('daily_windows', []) : ($selectedCampaign->daily_windows ?? []))
                        @php($dailyWindows = array_map(fn ($w) => $w + $rate, array_values($savedWindows)))
                        <div x-data="{ rate: @js($rate), windows: @js($dailyWindows) }" class="space-y-4">
                            <div>
                                <x-input-label :value="__('Faixas de horário (opcional)')" />
                                <template x-for="(w, i) in windows" :key="i">
                                    <div class="mt-2 p-3 rounded-md border border-gray-200 dark:border-gray-600 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <span class="w-12 shrink-0 text-sm text-gray-500">das</span>
                                            <x-text-input class="block w-full min-w-0" type="time" aria-label="Início da faixa" x-bind:name="`daily_windows[${i}][start]`" x-model="w.start" required />
                                            <span class="text-sm text-gray-500">às</span>
                                            <x-text-input class="block w-full min-w-0" type="time" aria-label="Fim da faixa" x-bind:name="`daily_windows[${i}][end]`" x-model="w.end" required />
                                            <button type="button" x-on:click="windows.splice(i, 1)" title="Remover faixa"
                                                class="shrink-0 px-2 text-lg leading-none text-gray-400 hover:text-red-500">&times;</button>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="w-12 shrink-0 text-sm text-gray-500">enviar</span>
                                            <x-text-input class="block w-full min-w-0" type="number" min="1" max="10000" aria-label="Número de postbacks na faixa" x-bind:name="`daily_windows[${i}][count]`" x-model="w.count" required />
                                            <span class="text-sm text-gray-500">por</span>
                                            <select x-bind:name="`daily_windows[${i}][frequency]`" x-model="w.frequency" aria-label="Unidade do ritmo na faixa" class="block w-full min-w-0 rounded-md border-gray-300 shadow-sm">
                                                <option value="minute">minuto</option>
                                                <option value="hour">hora</option>
                                            </select>
                                            <span class="shrink-0 px-2 text-lg leading-none invisible" aria-hidden="true">&times;</span>
                                        </div>
                                    </div>
                                </template>
                                <button type="button" x-show="windows.length < 10" x-on:click="windows.push({ start: '', end: '', ...rate })"
                                    class="mt-2 self-start text-sm text-indigo-600 dark:text-indigo-400 underline"
                                    x-text="windows.length ? '+ Adicionar outra faixa' : '+ Adicionar faixa'"></button>
                                <p class="mt-1 text-sm text-gray-500">Valem todos os dias, cada uma com o seu ritmo. Fora das faixas o envio espera e continua quando a próxima abrir. Sem nenhuma faixa, dispara o dia todo.</p>
                                <x-input-error :messages="collect($errors->get('daily_windows*'))->flatten()->unique()->all()" class="mt-2" />
                            </div>

                            <template x-if="!windows.length">
                                <div>
                                    <x-input-label for="postback_count" :value="__('Número de postbacks')" />
                                    <div class="flex items-center gap-2 mt-1">
                                        <x-text-input id="postback_count" class="block w-full min-w-0" type="number" min="1" max="10000" name="postback_count" x-model="rate.count" required />
                                        <span class="text-sm text-gray-500">por</span>
                                        <select name="postback_frequency" x-model="rate.frequency" aria-label="Unidade do ritmo" class="block w-full min-w-0 rounded-md border-gray-300 shadow-sm">
                                            <option value="minute">minuto</option>
                                            <option value="hour">hora</option>
                                        </select>
                                    </div>
                                </div>
                            </template>
                            <x-input-error :messages="$errors->get('postback_count')" class="mt-2" />
                            <p class="text-sm text-gray-500">O ritmo é uma média: a quantidade de cada minuto e o segundo de cada envio são sorteados.</p>
                        </div>

                        <div class="mt-4">
                            <x-primary-button class="w-full justify-center">
                                {{ __('Iniciar Postbacks') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
