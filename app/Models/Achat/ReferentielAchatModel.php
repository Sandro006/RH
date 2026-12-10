<?php

declare(strict_types=1);

namespace App\Models\Achat;

use App\Exceptions\ConflitException;
use App\Exceptions\DonneesIncoherentesException;
use App\Exceptions\ObjetIntrouvableException;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

final class ReferentielAchatModel
{
    public const REFERENTIELS = [
        'fournisseurs' => 'Fournisseurs',
        'articles' => 'Produits et articles',
        'categories' => 'Catégories',
        'unites' => 'Unités de mesure',
        'services' => 'Services Gestion RH',
        'centres-cout' => 'Centres de coût',
        'tva' => 'Taux de TVA',
    ];

    private const TABLES = [
        'fournisseurs' => 'achat_fournisseur',
        'articles' => 'achat_article',
        'categories' => 'achat_categorie',
        'unites' => 'achat_unite',
        'services' => 'service',
        'centres-cout' => 'achat_centre_cout',
        'tva' => 'achat_tva',
    ];

    public const LIENS = [
        'articles' => [
            'id_categorie' => ['Catégorie', 'categories'],
            'id_unite' => ['Unité de mesure', 'unites'],
            'id_tva' => ['Taux de TVA', 'tva'],
        ],
        'centres-cout' => ['id_service' => ['Service Gestion RH', 'services']],
    ];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function lister(string $type): array
    {
        $lignes = $this->db->table($this->table($type))->orderBy('nom')->get()->getResultArray();
        foreach ($lignes as &$ligne) {
            $ligne = $this->normaliser($type, $ligne);
        }
        unset($ligne);

        return $lignes;
    }

    public function trouver(string $type, int $id): array
    {
        $ligne = $this->db->table($this->table($type))
            ->where($type === 'services' ? 'id_service' : 'id', $id)->get()->getRowArray();
        if ($ligne === null) {
            throw new ObjetIntrouvableException('Entrée de référentiel introuvable.');
        }

        return $this->normaliser($type, $ligne);
    }

    public function enregistrer(string $type, ?int $id, array $saisie): int
    {
        $table = $this->table($type);
        if ($type === 'services') {
            throw new DonneesIncoherentesException('Les services se gèrent dans Gestion RH.');
        }
        $actuel = $id === null ? [] : $this->trouver($type, $id);
        $code = strtoupper($this->texte($saisie, 'code', 40));
        $nom = $this->texte($saisie, 'nom', 150);
        if (!preg_match('/\A[A-Z0-9][A-Z0-9_.-]*\z/', $code) || $nom === '') {
            throw new DonneesIncoherentesException('Indiquez un code valide et un libellé.');
        }
        $actif = $saisie['actif'] ?? null;
        if (!in_array($actif, ['0', '1', false, true], true)) {
            throw new DonneesIncoherentesException('Statut invalide.');
        }
        $valeurs = ['code' => $code, 'nom' => $nom, 'actif' => $actif === '1' || $actif === true];

        if ($type === 'fournisseurs') {
            $email = $this->texte($saisie, 'email', 254);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new DonneesIncoherentesException('Adresse e-mail invalide.');
            }
            $telephone = $this->texte($saisie, 'telephone', 40);
            $valeurs += ['email' => $email === '' ? null : $email, 'telephone' => $telephone === '' ? null : $telephone];
        }
        if ($type === 'tva') {
            $taux = $saisie['taux'] ?? '';
            $taux = is_string($taux) || is_int($taux) || is_float($taux) ? str_replace(',', '.', (string) $taux) : '';
            if (!preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,2})?\z/', $taux) || $taux > 100) {
                throw new DonneesIncoherentesException('Le taux de TVA doit être compris entre 0 et 100 %.');
            }
            $valeurs['taux'] = $taux;
        }

        foreach (self::LIENS[$type] ?? [] as $cle => [$libelle, $relation]) {
            $reference = filter_var($saisie[$cle] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($reference === false) {
                throw new DonneesIncoherentesException("Sélectionnez une valeur pour « {$libelle} ».");
            }
            $lie = $this->trouver($relation, $reference);
            if (!$lie['actif'] && (int) ($actuel[$cle] ?? 0) !== $reference) {
                throw new DonneesIncoherentesException("« {$libelle} » doit être actif.");
            }
            $valeurs[$cle] = $reference;
        }

        $doublon = $this->db->table($table)->where('code', $code);
        if ($id !== null) {
            $doublon->where('id !=', $id);
        }
        if ($doublon->countAllResults() > 0) {
            throw new ConflitException('Ce code existe déjà dans le référentiel.');
        }
        $builder = $this->db->table($table);
        $enregistre = $id === null ? $builder->insert($valeurs) : $builder->where('id', $id)->update($valeurs);
        if (!$enregistre) {
            throw new RuntimeException('Impossible d’enregistrer l’entrée de référentiel.');
        }

        return $id ?? (int) $this->db->insertID();
    }

    private function table(string $type): string
    {
        return self::TABLES[$type] ?? throw new ObjetIntrouvableException('Référentiel Achat introuvable.');
    }

    private function normaliser(string $type, array $ligne): array
    {
        if ($type === 'services') {
            return ['id' => $ligne['id_service'], 'nom' => $ligne['nom'], 'actif' => true];
        }
        $ligne['actif'] = in_array($ligne['actif'], [true, 't', '1', 1], true);

        return $ligne;
    }

    private function texte(array $saisie, string $cle, int $limite): string
    {
        $valeur = $saisie[$cle] ?? '';
        if (!is_string($valeur) || mb_strlen(trim($valeur)) > $limite) {
            throw new DonneesIncoherentesException('Valeur invalide ou trop longue.');
        }

        return trim($valeur);
    }
}
