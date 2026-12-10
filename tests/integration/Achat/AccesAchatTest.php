<?php

declare(strict_types=1);

namespace Tests\Integration\Achat;

use App\Libraries\Achat\PermissionsAchat;
use App\Libraries\Common\AuditService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

final class AccesAchatTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const ID_RH = 42;
    private const IDENTIFIANT = 'compte-rh-achat-test';
    private const MOT_DE_PASSE = 'Compte.Achat42';

    private array $tablesTemporaires = [];
    private AuditService $audit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = db_connect('tests');
        if (!in_array($this->db->DBDriver, ['SQLite3', 'Postgre'], true)) {
            $this->markTestSkipped('Les tests Achat utilisent des tables temporaires SQLite ou PostgreSQL.');
        }
        $this->creerTable('utilisateur', '
            id_utilisateur INTEGER PRIMARY KEY,
            id_employe INTEGER,
            identifiant VARCHAR(120) NOT NULL UNIQUE,
            mot_de_passe_hash VARCHAR(255) NOT NULL,
            role VARCHAR(80) NOT NULL,
            actif BOOLEAN NOT NULL,
            doit_changer_mot_de_passe BOOLEAN NOT NULL DEFAULT FALSE,
            derniere_connexion VARCHAR(50),
            tentatives_echec INTEGER NOT NULL DEFAULT 0,
            verrouille_jusqu_a VARCHAR(50)
        ');
        $this->creerTable('achat_role_utilisateur', 'id_utilisateur INTEGER, role VARCHAR(32), PRIMARY KEY (id_utilisateur, role)');
        $this->db->table('utilisateur')->insert([
            'id_utilisateur' => self::ID_RH,
            'identifiant' => self::IDENTIFIANT,
            'mot_de_passe_hash' => password_hash(self::MOT_DE_PASSE, PASSWORD_BCRYPT, ['cost' => 4]),
            'role' => 'admin',
            'actif' => true,
        ]);

        $this->audit = $this->createMock(AuditService::class);
        Services::injectMock('auditService', $this->audit);
    }

    protected function tearDown(): void
    {
        try {
            foreach (array_reverse($this->tablesTemporaires) as $table) {
                $schema = $this->db->DBDriver === 'Postgre' ? 'pg_temp' : 'temp';
                $this->db->query("DROP TABLE {$schema}.{$table}");
            }
        } finally {
            Services::resetSingle('auditService');
            parent::tearDown();
        }
    }

    public function testConnexionAchatReutiliseLeCompteRhEtLaFermeturePreserveLaSessionRh(): void
    {
        $this->get('api/achats/session')->assertStatus(401);
        $this->connecterRh();
        $this->withSession()->get('achats')->assertSee('Connexion Achat');
        $this->ouvrirAchat();

        $reponse = $this->withSession()->get('api/achats/session');
        $reponse->assertStatus(200);
        $identite = json_decode($reponse->getJSON(), true, flags: JSON_THROW_ON_ERROR)['utilisateur'];
        $this->assertSame(self::ID_RH, $identite['idUtilisateur']);
        $this->assertSame(self::IDENTIFIANT, $identite['identifiant']);
        $this->assertSame(self::IDENTIFIANT, $identite['nom']);
        $this->assertSame(1, $this->db->table('utilisateur')->countAllResults());

        $this->withSession()->post('achats/session/fermer', [csrf_token() => csrf_hash()])->assertStatus(303);
        $this->withSession()->get('api/achats/session')->assertStatus(401);
        $this->withSession()->get('api/auth/session')->assertStatus(200);
    }

    public function testUnAdministrateurRhSansRoleAchatNeVoitPasLesMenusAdministration(): void
    {
        $this->connecterRh();
        $this->ouvrirAchat();

        $this->withSession()->get('api/achats/configuration')->assertStatus(403);
        $vue = $this->withSession()->get('achats/permissions');
        $vue->assertStatus(200);
        $vue->assertSee('Aucun rôle Achat attribué.');
        $this->assertStringNotContainsString(esc(site_url('achats/roles'), 'attr'), $vue->response()->getBody());
        $this->assertStringNotContainsString(esc(site_url('achats/configuration'), 'attr'), $vue->response()->getBody());
    }

    public function testPlusieursRolesAchatCumulentLesPermissionsEtOuvrentLeMenuAutorise(): void
    {
        $this->attribuer('acheteur', 'finance');
        $this->connecterRh();
        $this->ouvrirAchat();

        $reponse = $this->withSession()->get('api/achats/permissions');
        $reponse->assertStatus(200);
        $droits = json_decode($reponse->getJSON(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['acheteur', 'finance'], $droits['roles']);
        $this->assertContains('commande.emettre', $droits['permissions']);
        $this->assertContains('paiement.enregistrer', $droits['permissions']);
        $this->assertNotContains(PermissionsAchat::GERER_ROLES, $droits['permissions']);

        $vue = $this->withSession()->get('achats/permissions');
        $vue->assertSee('Tableau de bord Achat');
        $vue->assertSee('Enregistrer un paiement');
        $vue->assertDontSee('Permissions par rôle');
        $this->assertStringNotContainsString(esc(site_url('achats/roles'), 'attr'), $vue->response()->getBody());
    }

    public function testLeMenuSActualiseQuandLeRoleAdministrateurAchatEstAttribuePuisRetire(): void
    {
        $this->connecterRh();
        $this->ouvrirAchat();
        $this->attribuer('administrateur_achat');

        $vue = $this->withSession()->get('achats/permissions');
        $vue->assertSee('Permissions par rôle');
        $vue->assertSee('Approbateur N3');
        foreach (['roles', 'referentiels', 'configuration'] as $route) {
            $this->assertStringContainsString(esc(site_url('achats/' . $route), 'attr'), $vue->response()->getBody());
        }
        $this->withSession()->get('api/achats/roles')->assertStatus(200);

        $this->db->table('achat_role_utilisateur')->where('id_utilisateur', self::ID_RH)->delete();
        $this->withSession()->get('api/achats/roles')->assertStatus(403);
        $vue = $this->withSession()->get('achats/permissions');
        $vue->assertDontSee('Permissions par rôle');
        $this->assertStringNotContainsString(esc(site_url('achats/roles'), 'attr'), $vue->response()->getBody());
    }

    public function testCompteDesactiveRefuseUneSessionDejaOuverte(): void
    {
        $this->connecterRh();
        $this->ouvrirAchat();
        $this->db->table('utilisateur')->where('id_utilisateur', self::ID_RH)->update(['actif' => false]);
        $this->audit->expects($this->once())->method('journaliser')->with(
            self::ID_RH,
            'REFUS',
            'achat_session',
            self::ID_RH,
            ['motif' => 'compte_rh_desactive'],
            $this->anything(),
        );

        $this->withSession()->get('api/achats/session')->assertStatus(401);
    }

    private function connecterRh(): void
    {
        $this->withSession([])->post('api/auth/login', [
            'identifiant' => self::IDENTIFIANT,
            'motDePasse' => self::MOT_DE_PASSE,
        ])->assertStatus(200);
    }

    private function ouvrirAchat(): void
    {
        $this->withSession()->post('achats/session', [csrf_token() => csrf_hash()])->assertStatus(303);
    }

    private function attribuer(string ...$roles): void
    {
        foreach ($roles as $role) {
            $this->db->table('achat_role_utilisateur')->insert(['id_utilisateur' => self::ID_RH, 'role' => $role]);
        }
    }

    private function creerTable(string $nom, string $colonnes): void
    {
        $table = $this->db->escapeIdentifiers($this->db->prefixTable($nom));
        $this->db->query("CREATE TEMP TABLE {$table} ({$colonnes})");
        $this->tablesTemporaires[] = $table;
    }
}
