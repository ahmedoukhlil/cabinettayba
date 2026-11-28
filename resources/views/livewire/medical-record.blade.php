@php
    $componentId = $this->getId();
    $patientName = trim(($patient->Prenom ?? '').' '.($patient->Nom ?? '')) ?: 'Patient';
    $activeFindings = $findings->where('status', 'active');
    $medicalAlerts = collect($medicalQuestions)->filter(
        fn ($label, $code) => ($healthAnswers[$code] ?? 'unknown') === 'yes'
    );
    $medicalQuestionnaireCompleted = collect($healthAnswers)->contains(
        fn ($answer) => $answer !== 'unknown'
    );
    $severityLabels = ['mild' => 'Légère', 'moderate' => 'Modérée', 'severe' => 'Sévère'];
    $targetLabels = [
        'upper' => 'Arcade supérieure', 'lower' => 'Arcade inférieure', 'all' => 'Toute la bouche',
        'gums' => 'Gencives', 'tongue' => 'Langue', 'palate' => 'Palais',
        'lips' => 'Lèvres', 'cheeks' => 'Joues',
    ];
@endphp

<div
    class="medical-record relative flex h-full min-h-0 flex-col bg-slate-50"
    x-data
    x-on:odontogram-selection-change.window="if ($event.detail.componentId === @js($componentId)) $wire.updateSelectedTeeth($event.detail.teeth)"
>
    <div class="shrink-0 border-b border-slate-200 bg-white px-3 py-3 sm:px-5">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate font-bold text-slate-900">{{ $patientName }}</p>
                <p class="text-xs text-slate-500">N° fiche {{ $patient->IdentifiantPatient ?: '—' }} · {{ $patient->Telephone1 ?: 'Sans téléphone' }}</p>
            </div>
            @if($activeFindings->isNotEmpty())
                <span class="shrink-0 rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700">
                    {{ $activeFindings->count() }} actif{{ $activeFindings->count() > 1 ? 's' : '' }}
                </span>
            @endif
        </div>
    </div>

    @if(session()->has('medical-message'))
        <div class="mx-3 mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm font-medium text-green-800" role="status">
            {{ session('medical-message') }}
        </div>
    @endif

    <nav class="medical-tabs shrink-0 border-b border-slate-200 bg-white" aria-label="Dossier médical">
        @foreach(['summary' => ['fa-chart-pie', 'Résumé'], 'health' => ['fa-notes-medical', 'Santé'], 'odontogram' => ['fa-tooth', 'Dents'], 'plan' => ['fa-list-check', 'Plan'], 'documents' => ['fa-camera', 'Documents']] as $tab => [$icon, $label])
            <button type="button" wire:click="setTab('{{ $tab }}')" class="{{ $activeTab === $tab ? 'is-active' : '' }}">
                <i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
            </button>
        @endforeach
    </nav>

    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
        @if($activeTab === 'summary')
            <div class="space-y-4 p-3 sm:p-5">
                <div class="grid grid-cols-3 gap-2">
                    <div class="medical-stat"><strong>{{ $activeFindings->count() }}</strong><span>Constats actifs</span></div>
                    <div class="medical-stat"><strong>{{ $plan?->items?->count() ?? 0 }}</strong><span>Soins planifiés</span></div>
                    <div class="medical-stat"><strong>{{ $documents->count() }}</strong><span>Documents</span></div>
                </div>
                <section class="rounded-xl border {{ $medicalAlerts->isNotEmpty() ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-white' }} p-4">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-bold text-slate-900">Antécédents et précautions</h3>
                        <button type="button" wire:click="setTab('health')" class="min-h-11 rounded-lg px-3 text-sm font-bold text-primary">Voir</button>
                    </div>
                    @if($medicalAlerts->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($medicalAlerts as $label)
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">{{ $label }}</span>
                            @endforeach
                        </div>
                    @elseif($medicalQuestionnaireCompleted)
                        <p class="mt-1 text-sm text-slate-500">Aucune réponse positive enregistrée.</p>
                    @else
                        <p class="mt-1 text-sm font-medium text-amber-800">Questionnaire médical non renseigné.</p>
                    @endif
                </section>
                <section class="rounded-xl border border-slate-200 bg-white p-4">
                    <h3 class="font-bold text-slate-900">Derniers constats</h3>
                    <div class="mt-3 space-y-3">
                        @forelse($findings->take(5) as $finding)
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $finding->condition_label }} · {{ $targetLabels[$finding->target_code] ?? $finding->target_code }}</p>
                                    <p class="text-xs text-slate-500">{{ $finding->observed_at->format('d/m/Y H:i') }} · {{ $severityLabels[$finding->severity] ?? $finding->severity }}</p>
                                </div>
                                <span class="rounded-full px-2 py-1 text-xs font-bold {{ $finding->status === 'active' ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' }}">
                                    {{ $finding->status === 'active' ? 'Actif' : 'Résolu' }}
                                </span>
                            </div>
                        @empty
                            <p class="py-5 text-center text-sm text-slate-500">Aucun constat clinique enregistré.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @elseif($activeTab === 'health')
            <form wire:submit="saveMedicalQuestionnaire" class="space-y-3 p-3 sm:p-5">
                <section class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                    <h3 class="font-bold text-blue-950">Questionnaire médical</h3>
                    <p class="mt-1 text-sm text-blue-900">Renseignez les informations déclarées par le patient. Ajoutez une précision lorsque la réponse nécessite une vigilance particulière.</p>
                </section>

                @foreach($medicalQuestions as $code => $label)
                    <fieldset class="medical-question rounded-xl border border-slate-200 bg-white p-3 sm:p-4">
                        <legend class="px-1 text-sm font-bold text-slate-900">{{ $label }}</legend>
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            @foreach(['yes' => 'Oui', 'no' => 'Non', 'unknown' => 'Inconnu'] as $value => $answerLabel)
                                <label>
                                    <input type="radio" wire:model="healthAnswers.{{ $code }}" value="{{ $value }}" class="peer sr-only" @disabled(!$canEdit)>
                                    <span class="medical-answer medical-answer-{{ $value }}">{{ $answerLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        <textarea wire:model="healthDetails.{{ $code }}" rows="2" maxlength="1000" placeholder="Précisez la maladie, le traitement ou la réaction" class="medical-question-details form-textarea mt-2" @disabled(!$canEdit)></textarea>
                        @error('healthDetails.'.$code)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach

                @if($canEdit)
                    <div class="sticky bottom-0 border-t border-slate-200 bg-slate-50 py-3 pb-[max(.75rem,env(safe-area-inset-bottom))]">
                        <button type="submit" class="btn-primary min-h-12 w-full justify-center">
                            <i class="fas fa-save" aria-hidden="true"></i> Enregistrer le questionnaire
                        </button>
                    </div>
                @endif
            </form>
        @elseif($activeTab === 'odontogram')
            <div class="space-y-3 p-3 sm:p-5" x-data="{ arch: 'upper' }">
                <div class="grid grid-cols-3 rounded-xl bg-slate-200 p-1">
                    @foreach(['upper' => 'Supérieure', 'lower' => 'Inférieure', 'full' => 'Complète'] as $arch => $label)
                        <button type="button" class="min-h-11 rounded-lg text-sm font-bold" :class="arch === '{{ $arch }}' ? 'bg-white text-primary shadow-sm' : 'text-slate-600'"
                            @click="arch='{{ $arch }}'; window.dispatchEvent(new CustomEvent('odontogram-view', {detail:{componentId:@js($componentId), arch:'{{ $arch }}'}}))">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-2 sm:p-4">
                    <div
                        wire:ignore
                        data-odontogram
                        data-component-id="{{ $componentId }}"
                        data-findings='@json($chartFindings)'
                        class="min-h-[260px] w-full"
                    ></div>
                </div>

                <div class="flex gap-2 overflow-x-auto pb-1">
                    @foreach(['Q1','Q2','Q3','Q4'] as $quadrant)
                        <button type="button" wire:click="selectScope('quadrant', '{{ $quadrant }}')" class="medical-scope">{{ $quadrant }}</button>
                    @endforeach
                    <button type="button" wire:click="selectScope('arch', 'upper')" class="medical-scope">Haut</button>
                    <button type="button" wire:click="selectScope('arch', 'lower')" class="medical-scope">Bas</button>
                    <button type="button" wire:click="selectScope('full_mouth', 'all')" class="medical-scope">Toute la bouche</button>
                </div>

                <div class="flex gap-2 overflow-x-auto pb-1">
                    @foreach(['gums' => 'Gencives', 'tongue' => 'Langue', 'palate' => 'Palais', 'lips' => 'Lèvres', 'cheeks' => 'Joues'] as $code => $label)
                        <button type="button" wire:click="selectScope('soft_tissue', '{{ $code }}')" class="medical-scope">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="rounded-xl border border-blue-100 bg-blue-50 px-3 py-2 text-sm text-blue-900">
                    @if($selectedTargets)
                        Sélection : <strong>{{ $targetType === 'tooth' ? 'Dents ' : '' }}{{ implode(', ', array_map(fn($target) => $targetLabels[$target] ?? $target, $selectedTargets)) }}</strong>
                    @else
                        Touchez une ou plusieurs dents, ou choisissez une zone.
                    @endif
                </div>
                @error('selectedTargets')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror

                <section class="rounded-xl border border-slate-200 bg-white p-3">
                    <h3 class="font-bold text-slate-900">Historique clinique</h3>
                    <div class="mt-3 space-y-2">
                        @forelse($findings as $finding)
                            <article class="rounded-lg border border-slate-200 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $finding->condition_label }} · {{ $targetLabels[$finding->target_code] ?? 'Dent '.$finding->target_code }}</p>
                                        <p class="text-xs text-slate-500">{{ $finding->observed_at->format('d/m/Y H:i') }}@if($finding->surface) · Surface {{ $finding->surface }}@endif</p>
                                        @if($finding->notes)<p class="mt-1 text-sm text-slate-700">{{ $finding->notes }}</p>@endif
                                    </div>
                                    @if($finding->status === 'active' && $canEdit)
                                        <button type="button" wire:click="resolveFinding({{ $finding->id }})" class="min-h-11 rounded-lg border border-green-200 px-3 text-xs font-bold text-green-700">Résoudre</button>
                                    @else
                                        <span class="text-xs font-bold text-green-700">Résolu</span>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <p class="py-4 text-center text-sm text-slate-500">Aucun constat pour ce patient.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @elseif($activeTab === 'plan')
            <div class="space-y-4 p-3 sm:p-5">
                @if($canEdit)
                    <form wire:submit="addPlanItem" class="rounded-xl border border-slate-200 bg-white p-4">
                        <h3 class="font-bold text-slate-900">Ajouter un soin</h3>
                        <label class="mt-3 block text-sm font-semibold text-slate-700">Acte</label>
                        <select wire:model="planActId" class="form-select mt-1">
                            <option value="">Choisir un acte</option>
                            @foreach($acts as $act)<option value="{{ $act->ID }}">{{ $act->Acte }} — {{ number_format($act->PrixRef, 0, ',', ' ') }} MRU</option>@endforeach
                        </select>
                        @error('planActId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        <label class="mt-3 block text-sm font-semibold text-slate-700">Note</label>
                        <textarea wire:model="planNotes" class="form-textarea mt-1" rows="2"></textarea>
                        <button type="submit" class="btn-primary mt-3 w-full justify-center">Ajouter au plan</button>
                    </form>
                @endif
                <section class="space-y-2">
                    @forelse($plan?->items ?? [] as $item)
                        <article class="rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex justify-between gap-3">
                                <div><p class="font-bold text-slate-900">{{ $item->label }}</p><p class="text-sm text-slate-500">{{ $targetLabels[$item->target_code] ?? 'Dent '.$item->target_code }}</p></div>
                                <strong class="text-primary">{{ number_format($item->unit_price * $item->quantity, 0, ',', ' ') }} MRU</strong>
                            </div>
                            @if($canEdit)
                                <select wire:change="updatePlanItemStatus({{ $item->id }}, $event.target.value)" class="form-select mt-3">
                                    @foreach(['planned' => 'Planifié', 'accepted' => 'Accepté', 'completed' => 'Réalisé', 'cancelled' => 'Annulé'] as $value => $label)<option value="{{ $value }}" @selected($item->status === $value)>{{ $label }}</option>@endforeach
                                </select>
                            @endif
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Aucun acte dans le plan de traitement.</div>
                    @endforelse
                </section>
            </div>
        @else
            <div class="space-y-4 p-3 sm:p-5">
                @if($canEdit)
                    <form wire:submit="uploadDocument" class="rounded-xl border border-slate-200 bg-white p-4">
                        <h3 class="font-bold text-slate-900">Ajouter au dossier</h3>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <label class="medical-upload-button"><i class="fas fa-camera"></i><span>Prendre une photo</span><input type="file" wire:model="document" accept="image/*" capture="environment" class="sr-only"></label>
                            <label class="medical-upload-button"><i class="fas fa-file-arrow-up"></i><span>Choisir un fichier</span><input type="file" wire:model="document" accept="image/*,.pdf" class="sr-only"></label>
                        </div>
                        @if($document)<p class="mt-2 truncate text-sm font-medium text-primary">{{ $document->getClientOriginalName() }}</p>@endif
                        @error('document')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        <select wire:model="documentCategory" class="form-select mt-3"><option value="clinical_photo">Photo clinique</option><option value="xray">Radiographie</option><option value="prescription">Ordonnance</option><option value="analysis">Analyse</option><option value="other">Autre</option></select>
                        <textarea wire:model="documentCaption" class="form-textarea mt-3" rows="2" placeholder="Légende facultative"></textarea>
                        <button type="submit" class="btn-primary mt-3 w-full justify-center" wire:loading.attr="disabled" wire:target="document,uploadDocument"><span wire:loading.remove wire:target="uploadDocument">Enregistrer le document</span><span wire:loading wire:target="document,uploadDocument">Téléversement…</span></button>
                    </form>
                @endif
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @forelse($documents as $medicalDocument)
                        <a href="{{ route('medical-documents.show', $medicalDocument) }}" target="_blank" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            @if(str_starts_with($medicalDocument->mime_type, 'image/'))
                                <img src="{{ route('medical-documents.show', $medicalDocument) }}" alt="" loading="lazy" class="h-32 w-full object-cover">
                            @else
                                <div class="flex h-32 items-center justify-center bg-red-50 text-4xl text-red-700"><i class="fas fa-file-pdf"></i></div>
                            @endif
                            <div class="p-2"><p class="truncate text-sm font-bold text-slate-800">{{ $medicalDocument->caption ?: $medicalDocument->original_name }}</p><p class="text-xs text-slate-500">{{ $medicalDocument->created_at->format('d/m/Y') }}</p></div>
                        </a>
                    @empty
                        <p class="col-span-2 py-8 text-center text-sm text-slate-500 sm:col-span-3">Aucun document.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

    @if($activeTab === 'odontogram' && $canEdit)
        <div class="shrink-0 border-t border-slate-200 bg-white p-3 pb-[max(.75rem,env(safe-area-inset-bottom))]">
            <button type="button" wire:click="openFindingForm" class="btn-primary min-h-12 w-full justify-center"><i class="fas fa-plus"></i> Ajouter un constat</button>
        </div>
    @endif

    @if($showFindingSheet)
        <div class="medical-sheet-backdrop" wire:click.self="closeFindingForm">
            <form wire:submit="saveFinding" class="medical-sheet">
                <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-slate-300"></div>
                <div class="flex items-center justify-between"><h3 class="text-lg font-bold text-slate-900">Nouveau constat</h3><button type="button" wire:click="closeFindingForm" class="min-h-11 min-w-11 rounded-full text-slate-500"><i class="fas fa-times"></i></button></div>
                <label class="mt-3 block text-sm font-semibold">Pathologie</label>
                <div class="mt-2 flex gap-2 overflow-x-auto pb-2">
                    @foreach($conditions as $code => $condition)
                        <label class="shrink-0"><input type="radio" wire:model="conditionCode" value="{{ $code }}" class="peer sr-only"><span class="inline-flex min-h-11 items-center rounded-full border border-slate-300 px-3 text-sm font-bold peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white">{{ $condition['label'] }}</span></label>
                    @endforeach
                </div>
                @if($targetType === 'tooth')
                    <label class="mt-3 block text-sm font-semibold">Surface</label>
                    <div class="mt-2 grid grid-cols-6 gap-2">@foreach(['O','M','D','B','L','I'] as $value)<label><input type="radio" wire:model="surface" value="{{ $value }}" class="peer sr-only"><span class="flex min-h-11 items-center justify-center rounded-lg border border-slate-300 font-bold peer-checked:border-primary peer-checked:bg-primary-light peer-checked:text-primary">{{ $value }}</span></label>@endforeach</div>
                @endif
                <label class="mt-3 block text-sm font-semibold">Sévérité</label>
                <select wire:model="severity" class="form-select mt-1"><option value="mild">Légère</option><option value="moderate">Modérée</option><option value="severe">Sévère</option></select>
                <label class="mt-3 block text-sm font-semibold">Observation</label>
                <textarea wire:model="notes" class="form-textarea mt-1" rows="3" maxlength="2000"></textarea>
                <button type="submit" class="btn-primary mt-4 min-h-12 w-full justify-center">Enregistrer le constat</button>
            </form>
        </div>
    @endif
</div>
