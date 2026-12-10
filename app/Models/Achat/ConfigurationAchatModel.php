<?php

declare(strict_types=1);

namespace App\Models\Achat;

use App\Exceptions\ConflitException;
use App\Exceptions\DonneesIncoherentesException;
use App\Libraries\Common\AuditService;
use App\Models\Common\ActionModel;
use App\Models\Common\JournalAuditModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

final class ConfigurationAchatModel
{
    private const TABLE = 'achat_configuration';

    public const CHAMPS = [
        'seuil_finance' => ['Seuil de validation Finance (Ar)', 'decimal', 0, 999999999999.99, true],
        'finance_sous_seuil' => ['Validation Finance obligatoire sous le seuil', 'choix', ['0' => 'Non', '1' => 'Oui']],
        'seuil_n1' => ['Seuil d’approbation N1 (Ar)', 'decimal', 0, 999999999999.99, false],
        'seuil_n2' => ['Seuil d’approbation N2 (Ar)', 'decimal', 0, 999999999999.99, false],
        'seuil_n3' => ['Seuil d’approbation N3 (Ar)', 'decimal', 0, 999999999999.99, false],
        'minimum_fournisseurs' => ['Nombre minimum de fournisseurs', 'entier', 3, 2147483647, true],
        'tolerance_prix_pct' => ['Tolérance de prix (%)', 'decimal', 0, 100, true],
        'tolerance_quantite_pct' => ['Tolérance de quantité (%)', 'decimal', 0, 100, true],
        'delai_livraison_jours' => ['Délai de livraison (jours)', 'entier', 0, 2147483647, false],
        'delai_paiement_jours' => ['Délai de paiement (jours)', 'entier', 0, 2147483647, false],
        'regle_surplus' => ['Traitement des surplus', 'choix', [
            'refuser' => 'Refuser les surplus',
            'quarantaine_double_validation' => 'Quarantaine et double validation Acheteur + Finance',
        ]],
    ];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function lire(): array
    {
        return $this->ligne(false);
    }

    public function modifier(array $saisie, int $acteur, string $adresseIp): bool
    {
        $valeurs = $this->valider($saisie);
        $revision = filter_var($saisie['revision'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($revision === false) {
            throw new DonneesIncoherentesException('Version de configuration invalide.');
        }
        if (!$this->db->transBegin()) {
            throw new RuntimeException('Transaction de configuration indisponible.');
        }

        try {
            $actuelle = $this->ligne(true);
            if ($revision !== $actuelle['revision']) {
                throw new ConflitException('La configuration a changé. Vérifiez les valeurs avant de réessayer.');
            }
            $avant = array_intersect_key($actuelle, self::CHAMPS);
            $changements = [];
            foreach ($valeurs as $cle => $valeur) {
                if ($avant[$cle] !== $valeur) {
                    $changements[$cle] = $valeur;
                }
            }

            if ($changements !== []) {
                $this->db->table(self::TABLE)->where('id', 1)->update($changements + ['revision' => $revision + 1]);
                $audit = new AuditService(new JournalAuditModel($this->db), new ActionModel($this->db));
                $audit->journaliserObligatoire(
                    $acteur,
                    'UPDATE',
                    self::TABLE,
                    1,
                    ['avant' => array_intersect_key($avant, $changements), 'apres' => $changements],
                    $adresseIp,
                );
            }
            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('Impossible d’enregistrer la configuration Achat.');
            }
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $changements !== [];
    }

    private function ligne(bool $verrouiller): array
    {
        $sql = 'SELECT * FROM achat_configuration WHERE id = 1' . ($verrouiller ? ' FOR UPDATE' : '');
        $ligne = $this->db->query($sql)->getRowArray();
        if ($ligne === null) {
            throw new RuntimeException('Configuration Achat introuvable.');
        }
        $ligne['finance_sous_seuil'] = in_array($ligne['finance_sous_seuil'], [true, 't', '1', 1], true);
        $ligne['revision'] = (int) $ligne['revision'];
        foreach (self::CHAMPS as $cle => [, $type]) {
            if ($type === 'entier' && $ligne[$cle] !== null) {
                $ligne[$cle] = (int) $ligne[$cle];
            }
        }

        return $ligne;
    }

    private function valider(array $saisie): array
    {
        $valeurs = [];
        foreach (self::CHAMPS as $cle => $champ) {
            [$libelle, $type] = $champ;
            $valeur = $saisie[$cle] ?? null;
            if ($cle === 'finance_sous_seuil' && is_bool($valeur)) {
                $valeur = $valeur ? '1' : '0';
            }
            if ($type !== 'choix' && (is_int($valeur) || is_float($valeur))) {
                $valeur = (string) $valeur;
            }
            if ($type !== 'choix' && !$champ[4] && array_key_exists($cle, $saisie) && $valeur === null) {
                $valeur = '';
            }
            if (!is_string($valeur)) {
                throw new DonneesIncoherentesException("Valeur invalide pour « {$libelle} ».");
            }
            $valeur = trim($valeur);
            if ($type === 'choix') {
                if (!isset($champ[2][$valeur])) {
                    throw new DonneesIncoherentesException("Choix invalide pour « {$libelle} ».");
                }
                $valeurs[$cle] = $cle === 'finance_sous_seuil' ? $valeur === '1' : $valeur;
                continue;
            }

            [, , $minimum, $maximum, $obligatoire] = $champ;
            if ($valeur === '' && !$obligatoire) {
                $valeurs[$cle] = null;
                continue;
            }
            $format = $type === 'entier' ? '/\A[0-9]{1,10}\z/' : '/\A[0-9]{1,12}(?:[.,][0-9]{1,2})?\z/';
            $nombre = str_replace(',', '.', $valeur);
            if (!preg_match($format, $valeur) || $nombre < $minimum || $nombre > $maximum) {
                throw new DonneesIncoherentesException("Valeur hors limites pour « {$libelle} ».");
            }
            $valeurs[$cle] = $type === 'entier' ? (int) $nombre : number_format((float) $nombre, 2, '.', '');
        }

        $precedent = null;
        foreach (['seuil_n1', 'seuil_n2', 'seuil_n3'] as $cle) {
            if ($valeurs[$cle] === null) {
                continue;
            }
            if ($precedent !== null && $valeurs[$cle] < $precedent) {
                throw new DonneesIncoherentesException('Les seuils d’approbation N1, N2 et N3 doivent être croissants.');
            }
            $precedent = $valeurs[$cle];
        }

        return $valeurs;
    }
}
