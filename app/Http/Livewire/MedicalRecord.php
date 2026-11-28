<?php

namespace App\Http\Livewire;

use App\Models\Acte;
use App\Models\MedicalDocument;
use App\Models\MedicalHistoryAnswer;
use App\Models\OdontogramFinding;
use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Models\TreatmentPlanItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class MedicalRecord extends Component
{
    use WithFileUploads;

    private const CONDITIONS = [
        'caries' => ['label' => 'Carie', 'color' => '#dc2626'],
        'fracture' => ['label' => 'Fracture', 'color' => '#ea580c'],
        'missing' => ['label' => 'Dent absente', 'color' => '#64748b'],
        'filling' => ['label' => 'Obturation', 'color' => '#2563eb'],
        'crown' => ['label' => 'Couronne', 'color' => '#ca8a04'],
        'implant' => ['label' => 'Implant', 'color' => '#7c3aed'],
        'endodontic' => ['label' => 'Endodontie', 'color' => '#0891b2'],
        'mobility' => ['label' => 'Mobilité', 'color' => '#db2777'],
        'abscess' => ['label' => 'Abcès', 'color' => '#991b1b'],
        'gingivitis' => ['label' => 'Inflammation', 'color' => '#e11d48'],
        'monitoring' => ['label' => 'Surveillance', 'color' => '#16a34a'],
    ];

    private const MEDICAL_QUESTIONS = [
        'allergies' => 'Allergies connues',
        'current_medications' => 'Traitement médicamenteux en cours',
        'diabetes' => 'Diabète',
        'hypertension' => 'Hypertension artérielle',
        'heart_disease' => 'Maladie cardiaque ou valve/prothèse cardiaque',
        'anticoagulants' => 'Prise d’anticoagulants ou d’antiagrégants',
        'bleeding_disorder' => 'Trouble de la coagulation ou saignement prolongé',
        'asthma' => 'Asthme ou maladie respiratoire',
        'epilepsy' => 'Épilepsie ou convulsions',
        'kidney_disease' => 'Maladie rénale',
        'liver_disease' => 'Maladie du foie',
        'infectious_disease' => 'Maladie infectieuse transmissible',
        'pregnancy' => 'Grossesse ou allaitement',
        'anesthesia_reaction' => 'Réaction antérieure à une anesthésie',
        'smoking' => 'Tabac ou autre consommation à signaler',
    ];

    public $patientId;
    public $patient;
    public $activeTab = 'odontogram';
    public $canEdit = false;
    public $selectedTargets = [];
    public $targetType = 'tooth';
    public $conditionCode = 'caries';
    public $surface = '';
    public $severity = 'moderate';
    public $notes = '';
    public $showFindingSheet = false;
    public $document;
    public $documentCategory = 'clinical_photo';
    public $documentCaption = '';
    public $planActId = '';
    public $planNotes = '';
    public $healthAnswers = [];
    public $healthDetails = [];

    public function boot(): void
    {
        abort_unless(Auth::check(), 403);
    }

    public function mount($patientId): void
    {
        $this->patientId = (int) $patientId;
        $this->patient = $this->patientQuery()->findOrFail($this->patientId);
        $user = Auth::user();
        $this->canEdit = $user->isDocteurProprietaire() || $user->isDocteur();
        $this->loadMedicalHistory();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['summary', 'health', 'odontogram', 'plan', 'documents'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function saveMedicalQuestionnaire(): void
    {
        $this->ensureCanEdit();
        $this->validate([
            'healthAnswers' => ['required', 'array'],
            'healthAnswers.*' => ['required', 'in:yes,no,unknown'],
            'healthDetails' => ['array'],
            'healthDetails.*' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function (): void {
            foreach (self::MEDICAL_QUESTIONS as $code => $label) {
                $answer = $this->healthAnswers[$code] ?? 'unknown';
                abort_unless(in_array($answer, ['yes', 'no', 'unknown'], true), 422);

                MedicalHistoryAnswer::updateOrCreate(
                    [
                        'patient_id' => $this->patientId,
                        'cabinet_id' => Auth::user()->fkidcabinet,
                        'question_code' => $code,
                    ],
                    [
                        'question_label' => $label,
                        'answer' => $answer,
                        'details' => $answer === 'yes'
                            ? (trim((string) ($this->healthDetails[$code] ?? '')) ?: null)
                            : null,
                        'answered_by' => Auth::id(),
                        'answered_at' => now(),
                    ]
                );
            }
        });

        session()->flash('medical-message', 'Questionnaire médical enregistré.');
    }

    public function updateSelectedTeeth($teeth): void
    {
        $teeth = is_array($teeth) ? $teeth : [];
        $this->targetType = 'tooth';
        $this->selectedTargets = array_values(array_unique(array_filter(
            array_map('strval', $teeth),
            fn ($tooth) => preg_match('/^[1-4][1-8]$/', $tooth)
        )));
    }

    public function selectScope(string $type, string $code): void
    {
        $scopes = [
            'quadrant' => ['Q1', 'Q2', 'Q3', 'Q4'],
            'arch' => ['upper', 'lower'],
            'full_mouth' => ['all'],
            'soft_tissue' => ['gums', 'tongue', 'palate', 'lips', 'cheeks'],
        ];
        abort_unless(isset($scopes[$type]) && in_array($code, $scopes[$type], true), 422);

        $this->targetType = $type;
        $this->selectedTargets = [$code];
        $this->dispatch(
            'odontogram-preset',
            componentId: $this->getId(),
            teeth: $this->teethForScope($type, $code)
        );
    }

    public function openFindingForm(): void
    {
        $this->ensureCanEdit();
        if ($this->selectedTargets === []) {
            $this->addError('selectedTargets', 'Sélectionnez une dent ou une zone de la bouche.');
            return;
        }
        $this->resetValidation();
        $this->showFindingSheet = true;
    }

    public function closeFindingForm(): void
    {
        $this->showFindingSheet = false;
    }

    public function saveFinding(): void
    {
        $this->ensureCanEdit();
        $conditionCodes = implode(',', array_keys(self::CONDITIONS));
        $this->validate([
            'conditionCode' => ['required', 'in:' . $conditionCodes],
            'surface' => ['nullable', 'in:O,M,D,B,L,I'],
            'severity' => ['required', 'in:mild,moderate,severe'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'targetType' => ['required', 'in:tooth,quadrant,arch,full_mouth,soft_tissue'],
            'selectedTargets' => ['required', 'array', 'min:1', 'max:32'],
            'selectedTargets.*' => ['required', 'string', 'max:30'],
        ]);
        $this->ensureTargetsAreValid();

        $condition = self::CONDITIONS[$this->conditionCode];
        DB::transaction(function () use ($condition): void {
            foreach ($this->selectedTargets as $target) {
                OdontogramFinding::create([
                    'patient_id' => $this->patientId,
                    'cabinet_id' => Auth::user()->fkidcabinet,
                    'doctor_id' => Auth::user()->fkidmedecin ?: null,
                    'created_by' => Auth::id(),
                    'target_type' => $this->targetType,
                    'target_code' => $target,
                    'surface' => $this->targetType === 'tooth' ? ($this->surface ?: null) : null,
                    'condition_code' => $this->conditionCode,
                    'condition_label' => $condition['label'],
                    'severity' => $this->severity,
                    'status' => 'active',
                    'notes' => trim($this->notes) ?: null,
                    'observed_at' => now(),
                ]);
            }
        });

        $this->showFindingSheet = false;
        $this->selectedTargets = [];
        $this->surface = '';
        $this->severity = 'moderate';
        $this->notes = '';
        $this->dispatch('odontogram-preset', componentId: $this->getId(), teeth: []);
        $this->dispatch(
            'odontogram-findings-updated',
            componentId: $this->getId(),
            findings: $this->findingsForChart()
        );
        session()->flash('medical-message', 'Constat clinique enregistré.');
    }

    public function resolveFinding(int $findingId): void
    {
        $this->ensureCanEdit();
        $finding = $this->findingQuery()->findOrFail($findingId);
        $finding->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
        ]);
        $this->dispatch(
            'odontogram-findings-updated',
            componentId: $this->getId(),
            findings: $this->findingsForChart()
        );
    }

    public function uploadDocument(): void
    {
        $this->ensureCanEdit();
        $this->validate([
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'documentCategory' => ['required', 'in:clinical_photo,xray,prescription,analysis,other'],
            'documentCaption' => ['nullable', 'string', 'max:500'],
        ]);

        $extension = strtolower($this->document->getClientOriginalExtension() ?: 'bin');
        $fileName = Str::uuid() . '.' . $extension;
        $sha256 = hash_file('sha256', $this->document->getRealPath());
        $fileSize = $this->document->getSize();
        $mimeType = $this->document->getMimeType() ?: 'application/octet-stream';
        $originalName = $this->document->getClientOriginalName();
        $path = $this->document->storeAs(
            'medical-documents/patient-' . $this->patientId,
            $fileName,
            'local'
        );

        MedicalDocument::create([
            'patient_id' => $this->patientId,
            'cabinet_id' => Auth::user()->fkidcabinet,
            'uploaded_by' => Auth::id(),
            'category' => $this->documentCategory,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'sha256' => $sha256,
            'storage_path' => $path,
            'caption' => trim($this->documentCaption) ?: null,
        ]);

        $this->reset(['document', 'documentCaption']);
        session()->flash('medical-message', 'Document ajouté au dossier médical.');
    }

    public function addPlanItem(): void
    {
        $this->ensureCanEdit();
        $this->validate([
            'planActId' => ['required', 'integer'],
            'planNotes' => ['nullable', 'string', 'max:1000'],
        ]);
        $act = Acte::where('Masquer', 0)->findOrFail((int) $this->planActId);
        $plan = TreatmentPlan::firstOrCreate(
            [
                'patient_id' => $this->patientId,
                'cabinet_id' => Auth::user()->fkidcabinet,
                'status' => 'draft',
            ],
            ['doctor_id' => Auth::user()->fkidmedecin ?: null]
        );
        $target = $this->selectedTargets[0] ?? 'all';
        $targetType = $this->selectedTargets === [] ? 'full_mouth' : $this->targetType;

        TreatmentPlanItem::create([
            'treatment_plan_id' => $plan->getKey(),
            'act_id' => $act->getKey(),
            'target_type' => $targetType,
            'target_code' => $target,
            'label' => $act->Acte ?: 'Acte dentaire',
            'unit_price' => $act->PrixRef,
            'quantity' => 1,
            'status' => 'planned',
            'sort_order' => ($plan->items()->max('sort_order') ?? 0) + 1,
            'notes' => trim($this->planNotes) ?: null,
        ]);

        $this->reset(['planActId', 'planNotes']);
        session()->flash('medical-message', 'Acte ajouté au plan de traitement.');
    }

    public function updatePlanItemStatus(int $itemId, string $status): void
    {
        $this->ensureCanEdit();
        abort_unless(in_array($status, ['planned', 'accepted', 'completed', 'cancelled'], true), 422);
        $planIds = TreatmentPlan::where('patient_id', $this->patientId)
            ->where('cabinet_id', Auth::user()->fkidcabinet)
            ->pluck('id');
        TreatmentPlanItem::whereIn('treatment_plan_id', $planIds)
            ->findOrFail($itemId)
            ->update(['status' => $status]);
    }

    public function render()
    {
        $findings = $this->findingQuery()->latest('observed_at')->limit(100)->get();
        $documents = MedicalDocument::where('patient_id', $this->patientId)
            ->where('cabinet_id', Auth::user()->fkidcabinet)
            ->latest()->get();
        $plan = TreatmentPlan::with('items')
            ->where('patient_id', $this->patientId)
            ->where('cabinet_id', Auth::user()->fkidcabinet)
            ->latest()->first();

        return view('livewire.medical-record', [
            'conditions' => self::CONDITIONS,
            'medicalQuestions' => self::MEDICAL_QUESTIONS,
            'findings' => $findings,
            'chartFindings' => $this->findingsForChart(),
            'documents' => $documents,
            'plan' => $plan,
            'acts' => Acte::where('Masquer', 0)->orderBy('Acte')->limit(300)->get(),
        ]);
    }

    private function findingsForChart(): array
    {
        return $this->findingQuery()->where('status', 'active')->get()->map(function ($finding) {
            return [
                'targetType' => $finding->target_type,
                'targetCode' => $finding->target_code,
                'label' => $finding->condition_label,
                'color' => self::CONDITIONS[$finding->condition_code]['color'] ?? '#64748b',
            ];
        })->values()->all();
    }

    private function loadMedicalHistory(): void
    {
        $saved = MedicalHistoryAnswer::where('patient_id', $this->patientId)
            ->where('cabinet_id', Auth::user()->fkidcabinet)
            ->get()
            ->keyBy('question_code');

        foreach (self::MEDICAL_QUESTIONS as $code => $label) {
            $answer = $saved->get($code);
            $this->healthAnswers[$code] = $answer?->answer ?? 'unknown';
            $this->healthDetails[$code] = $answer?->details ?? '';
        }
    }

    private function findingQuery()
    {
        return OdontogramFinding::where('patient_id', $this->patientId)
            ->where('cabinet_id', Auth::user()->fkidcabinet);
    }

    private function patientQuery()
    {
        return Patient::where('fkidcabinet', Auth::user()->fkidcabinet);
    }

    private function ensureCanEdit(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->isDocteurProprietaire() || $user->isDocteur()), 403);
    }

    private function ensureTargetsAreValid(): void
    {
        $allowed = match ($this->targetType) {
            'tooth' => array_map('strval', array_merge(
                range(11, 18), range(21, 28), range(31, 38), range(41, 48)
            )),
            'quadrant' => ['Q1', 'Q2', 'Q3', 'Q4'],
            'arch' => ['upper', 'lower'],
            'full_mouth' => ['all'],
            'soft_tissue' => ['gums', 'tongue', 'palate', 'lips', 'cheeks'],
            default => [],
        };

        if (array_diff($this->selectedTargets, $allowed) !== []) {
            throw ValidationException::withMessages([
                'selectedTargets' => 'La dent ou la zone sélectionnée est invalide.',
            ]);
        }
    }

    private function teethForScope(string $type, string $code): array
    {
        $quadrants = [
            'Q1' => range(11, 18), 'Q2' => range(21, 28),
            'Q3' => range(31, 38), 'Q4' => range(41, 48),
        ];
        if ($type === 'quadrant') {
            return array_map('strval', $quadrants[$code]);
        }
        if ($type === 'arch') {
            $keys = $code === 'upper' ? ['Q1', 'Q2'] : ['Q3', 'Q4'];
            return array_map('strval', array_merge(...array_map(fn ($key) => $quadrants[$key], $keys)));
        }
        if ($type === 'full_mouth') {
            return array_map('strval', array_merge(...array_values($quadrants)));
        }
        return [];
    }
}
