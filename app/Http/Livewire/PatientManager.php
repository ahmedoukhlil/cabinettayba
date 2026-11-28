<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\Patient;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\Dentspatient;
use Livewire\WithPagination;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PatientManager extends Component
{
    use WithPagination;

    // Propriétés pour la recherche et le filtrage
    public $search = '';
    public $sortField = 'Nom';
    public $sortDirection = 'asc';
    public $showInactive = false;
    public $showModal = false;
    public $isAssured = false;
    public $searchBy = 'all'; // all, name, nni, phone

    // Propriétés pour le formulaire
    public $patientId;
    public $nom;
    public $prenom;
    public $nni;
    public $dateNaissance;
    public $genre;
    public $telephone1;
    public $telephone2;
    public $adresse;
    public $identifiantAssurance;
    public $assureur;
    public $matriculeFonct;
    public $nomContact;
    public $classerSous;
    public $isActive = true;
    public $identifiantPatient;

    // Propriétés pour l'historique des paiements
    public $showPaymentHistoryModal = false;
    public $selectedPatientId;
    public $paymentHistory = [];
    public $showMedicalRecordModal = false;
    public $medicalRecordPatientId;

    public function rules()
    {
        return [
            'nom' => 'required|min:2|regex:/^[\p{L}\s-]+$/u',
            'prenom' => 'nullable|min:2|regex:/^[\p{L}\s-]+$/u',
            'nni' => [
                'nullable',
                function($attribute, $value, $fail) {
                    if ($value === 'Non renseigné') {
                        return;
                    }
                    if ($value && !preg_match('/^[A-Za-z0-9\-_. ]+$/', $value)) {
                        $fail('Le NNI ne doit contenir que des lettres, chiffres, espaces ou - _ . ou être "Non renseigné".');
                    }
                }
            ],
            'dateNaissance' => 'nullable|date|before_or_equal:today',
            'genre' => 'nullable|in:H,F',
            'telephone1' => 'required|min:8',
            'telephone2' => 'nullable|min:8',
            'adresse' => 'nullable',
            'identifiantAssurance' => 'nullable|min:1',
            'assureur' => 'nullable|integer',
            'matriculeFonct' => 'nullable|min:3',
            'nomContact' => 'nullable|min:3',
            'classerSous' => 'nullable|min:2',
            // 'identifiantPatient' => 'required|integer|unique:patients,IdentifiantPatient,' . ($this->patientId ?? 'NULL') . ',ID',
        ];
    }

    protected $messages = [
        'nom.required' => 'Le nom est requis',
        'nom.min' => 'Le nom doit contenir au moins 2 caractères',
        'nom.regex' => 'Le nom ne doit contenir que des lettres, espaces et tirets',
        'prenom.required' => 'Le prénom est requis',
        'prenom.min' => 'Le prénom doit contenir au moins 2 caractères',
        'prenom.regex' => 'Le prénom ne doit contenir que des lettres, espaces et tirets',
        'nni.regex' => 'Le NNI ne doit contenir que des lettres, chiffres, espaces ou - _ .',
        'dateNaissance.date' => 'La date de naissance n\'est pas valide',
        'dateNaissance.before' => 'La date de naissance doit être antérieure à aujourd\'hui',
        'genre.in' => 'Le genre doit être H ou F',
        'telephone1.required' => 'Le numéro de téléphone est requis',
        'telephone1.min' => 'Le numéro de téléphone doit contenir au moins 8 caractères',
        'telephone2.min' => 'Le numéro de téléphone secondaire doit contenir au moins 8 caractères',
        'adresse.min' => 'L\'adresse doit contenir au moins 5 caractères',
        'identifiantAssurance.min' => 'L\'identifiant d\'assurance doit contenir au moins 3 caractères',
        'matriculeFonct.min' => 'Le matricule fonctionnaire doit contenir au moins 3 caractères',
        'nomContact.min' => 'Le nom du contact doit contenir au moins 3 caractères',
        'classerSous.min' => 'La classification doit contenir au moins 2 caractères'
    ];

    public function mount()
    {
        $this->resetForm();
        $this->showInactive = false;
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function updatedShowInactive()
    {
        $this->resetPage();
    }

    public function resetForm()
    {
        $this->patientId = null;
        $this->identifiantPatient = null;
        $this->nom = '';
        $this->prenom = '';
        $this->nni = '';
        $this->dateNaissance = '';
        $this->genre = '';
        $this->telephone1 = '';
        $this->telephone2 = '';
        $this->adresse = '';
        $this->identifiantAssurance = '';
        $this->assureur = '';
        $this->matriculeFonct = '';
        $this->nomContact = '';
        $this->classerSous = '';
        $this->isActive = true;
        $this->isAssured = false;
    }

    public function edit($id)
    {
        $patient = $this->patientQuery()->find($id);
        if ($patient) {
            $this->patientId = $patient->ID;
            $this->identifiantPatient = $patient->IdentifiantPatient;
            $this->nom = $patient->Nom;
            $this->prenom = $patient->Prenom;
            $this->nni = $patient->NNI;
            $this->dateNaissance = $patient->DtNaissance ? Carbon::parse($patient->DtNaissance)->format('Y-m-d') : '';
            $this->genre = $patient->Genre;
            $this->telephone1 = $patient->Telephone1;
            $this->telephone2 = $patient->Telephone2;
            $this->adresse = $patient->Adresse;
            $this->identifiantAssurance = $patient->IdentifiantAssurance;
            $this->assureur = $patient->Assureur;
            $this->matriculeFonct = $patient->MatriculeFonct;
            $this->nomContact = $patient->NomContact;
            $this->classerSous = $patient->ClasserSous;
            $this->isActive = !$patient->choix;
            // Assureur=1 est aussi la valeur technique historique des patients non assurés.
            $this->isAssured = !empty($patient->IdentifiantAssurance);
        }
        $this->showModal = true;
    }

    public function openModal()
    {
        $this->resetForm();
        if (!$this->patientId) {
            $dernierIdentifiant = $this->patientQuery()->max('IdentifiantPatient') ?? 0;
            $this->identifiantPatient = $dernierIdentifiant + 1;
        }
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
    }

    public function save()
    {
        $rules = $this->rules();
        $rules['identifiantPatient'] = [
            'required',
            'integer',
            Rule::unique('patients', 'IdentifiantPatient')
                ->ignore($this->patientId, 'ID')
                ->where(fn ($query) => $query->where('fkidcabinet', Auth::user()->fkidcabinet)),
        ];
        if ($this->isAssured) {
            $rules['assureur'] = ['required', 'integer', Rule::exists('assureurs', 'IDAssureur')];
            $rules['identifiantAssurance'] = ['required', 'string', 'max:191'];
        }
        $this->validate($rules);

        try {
            $data = [
                'Nom' => trim($this->nom),
                'Prenom' => $this->nullableText($this->prenom),
                'NNI' => $this->nullableText($this->nni),
                'DtNaissance' => $this->dateNaissance ?: null,
                'Genre' => $this->genre ?: null,
                'Telephone1' => trim($this->telephone1),
                'Telephone2' => $this->nullableText($this->telephone2),
                'Adresse' => $this->nullableText($this->adresse),
                'IdentifiantAssurance' => $this->isAssured
                    ? $this->nullableText($this->identifiantAssurance)
                    : null,
                'Assureur' => $this->isAssured ? (int) $this->assureur : 1,
                'MatriculeFonct' => $this->nullableText($this->matriculeFonct),
                'NomContact' => $this->nullableText($this->nomContact)
                    ?: trim(($this->prenom ?: '') . ' ' . $this->nom),
                'ClasserSous' => $this->nullableText($this->classerSous),
                'choix' => !$this->isActive,
                'IdentifiantPatient' => $this->identifiantPatient,
            ];

            DB::transaction(function () use ($data) {
                if ($this->patientId) {
                    $patient = $this->patientQuery()->find($this->patientId);
                    if (!$patient) {
                        throw new \Exception('Patient non trouvé');
                    }
                    $patient->update($data);
                    session()->flash('message', 'Patient mis à jour avec succès.');
                } else {
                    $patient = Patient::create(array_merge($data, [
                        'Dtajout' => now(),
                        'fkidUser' => Auth::id(),
                        'fkidtypeTiers' => 1,
                        'DernDossierFermer' => 0,
                        'fkidcabinet' => Auth::user()->fkidcabinet,
                    ]));
                    if (!$patient) {
                        throw new \Exception('Erreur lors de la création du patient');
                    }
                    session()->flash('message', 'Patient créé avec succès.');
                }
            });

            $this->resetForm();
            $this->closeModal();
        } catch (\Exception $e) {
            report($e);
            session()->flash('error', 'Impossible d’enregistrer le patient. Vérifiez les informations puis réessayez.');
            // Conserver la modale et les valeurs saisies afin de permettre la correction.
        }
    }

    public function toggleStatus($id)
    {
        try {
            $patient = $this->patientQuery()->find($id);
            if ($patient) {
                $patient->choix = !$patient->choix;
                $patient->save();
                session()->flash('message', 'Statut du patient mis à jour avec succès.');
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Une erreur est survenue lors de la mise à jour du statut.');
        }
    }

    public function render()
    {
        $query = $this->patientQuery()
            ->when(!$this->showInactive, function($query) {
                $query->where('choix', false);
            })
            ->when($this->search, function($query) {
                $query->where(function($q) {
                    switch($this->searchBy) {
                        case 'name':
                            $q->where('Nom', 'like', '%' . $this->search . '%')
                              ->orWhere('Prenom', 'like', '%' . $this->search . '%');
                            break;
                        case 'nni':
                            $q->where('NNI', 'like', '%' . $this->search . '%');
                            break;
                        case 'phone':
                            $q->where('Telephone1', 'like', '%' . $this->search . '%')
                              ->orWhere('Telephone2', 'like', '%' . $this->search . '%');
                            break;
                        default:
                            $q->where('Nom', 'like', '%' . $this->search . '%')
                              ->orWhere('Prenom', 'like', '%' . $this->search . '%')
                              ->orWhere('NNI', 'like', '%' . $this->search . '%')
                              ->orWhere('Telephone1', 'like', '%' . $this->search . '%')
                              ->orWhere('Telephone2', 'like', '%' . $this->search . '%');
                    }
                });
            })
            ->orderBy($this->sortField, $this->sortDirection);

        $patients = $query->with('assureur')->paginate(10);

        // Correction pagination : si la page courante est vide et > 1, on revient à la première page
        if ($patients->isEmpty() && $patients->currentPage() > 1) {
            $this->resetPage();
            $patients = $query->with('assureur')->paginate(10);
        }

        return view('livewire.patient-manager', [
            'patients' => $patients,
            'assureurs' => \App\Models\Assureur::orderBy('LibAssurance')->get()
        ]);
    }

    public function calculateAge($dateNaissance)
    {
        if (!$dateNaissance) return null;
        return Carbon::parse($dateNaissance)->age;
    }

    public function getDentalHistory($patientId)
    {
        abort_unless($this->patientQuery()->whereKey($patientId)->exists(), 404);

        return Dentspatient::where('fkidpatient', $patientId)
            ->orderBy('DtAjout', 'desc')
            ->get();
    }

    public function showPaymentHistory($patientId)
    {
        abort_unless($this->patientQuery()->whereKey($patientId)->exists(), 404);

        $this->selectedPatientId = $patientId;
        $this->paymentHistory = \App\Models\CaisseOperation::where('fkidTiers', $patientId)
            ->where('fkidcabinet', Auth::user()->fkidcabinet)
            ->orderBy('dateoper', 'desc')
            ->get();
        $this->showPaymentHistoryModal = true;
    }

    public function openMedicalRecord($patientId)
    {
        abort_unless($this->patientQuery()->whereKey($patientId)->exists(), 404);
        $this->medicalRecordPatientId = (int) $patientId;
        $this->showMedicalRecordModal = true;
    }

    public function closeMedicalRecord()
    {
        $this->showMedicalRecordModal = false;
        $this->medicalRecordPatientId = null;
    }

    private function patientQuery()
    {
        return Patient::where('fkidcabinet', Auth::user()->fkidcabinet);
    }

    private function nullableText($value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    public function closePaymentHistoryModal()
    {
        $this->showPaymentHistoryModal = false;
        $this->selectedPatientId = null;
        $this->paymentHistory = [];
    }
}
