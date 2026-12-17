<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\PolicyDocument;
use Illuminate\Database\Seeder;

/**
 * REFERENCE data needed in every environment: what a guardian can agree to, and a DRAFT privacy notice.
 *
 * The notices below are PLACEHOLDERS WRITTEN WITHOUT LEGAL REVIEW. They are stored with status `draft`,
 * and in production the application refuses to use a draft notice, so real children cannot be registered
 * until counsel has approved wording and a notice is published with status `approved`
 * (docs/phase2/legal-review.md). Nothing here is legal advice.
 */
class ConsentReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([ConsentPurpose::LEARNER_PROFILE, ConsentPurpose::SCHOOL_ENROLMENT] as $code) {
            ConsentPurpose::query()->firstOrCreate(['code' => $code], ['required' => true]);
        }

        $notices = [
            'en' => "DRAFT NOTICE. NOT YET REVIEWED BY A LAWYER. NOT FOR PRODUCTION USE.\n\nWhat we keep about your child: a name you choose (a nickname is fine), and optionally the year and month of birth. We do not ask for a photograph, address, phone number, national identity number or any health information.\n\nWho can see it: you, and other adults you authorise (see the next paragraph). If you agree below, the teachers and administrators of your child's school who work with the class can see your child's name in that class. No one else can.\n\nOther adults you authorise: the primary guardian can invite other trusted adults to help. An adult you invite can see your child's name, class and practice history and can use learner mode. They cannot agree to anything on your behalf, withdraw agreement, correct, delete or download your child's information, or invite anyone. Each adult is shown this notice and must confirm they have read it before their access starts. You can remove an adult at any time, and they can stop at any time; access ends immediately. If your own account is closed, other adults' access is paused until AkabaGO staff have reviewed who has authority. It is never passed on automatically.\n\nWhy: so that your child can take part in learning activities and so teachers and parents can follow progress together.\n\nYour choices: you can withdraw your agreement at any time, which removes your child from the class immediately. You can also delete the profile permanently.\n\n[The remaining sections (legal basis, how long data is kept, where it is stored, your rights under Rwandan law, and contact details) must be written and approved by a qualified lawyer before this notice is used.]",
            'rw' => "IGISHUSHANYO. NTIRASUZUMWA N'UMUNYAMATEGEKO. NTIKORESHWE MU MUSHINGA UKORA.\n\nIbyo tubika ku mwana wawe: izina wihitiramo (akabyiniriro karahagije), kandi niba ubishaka umwaka n'ukwezi yavukiyemo. Ntidusaba ifoto, aderesi, nimero ya telefone, nimero y'indangamuntu cyangwa amakuru yose y'ubuzima.\n\nUbibona: wowe, n'abandi bantu bakuru wemerera (reba igika gikurikira). Niba wemeye hepfo, abarimu n'abayobozi b'ishuri ry'umwana wawe bakorana n'ikalasi bashobora kubona izina ry'umwana wawe muri iryo kalasi. Nta wundi.\n\nAbandi bantu bakuru wemerera: umubyeyi mukuru ashobora gutumira abandi bantu bizewe bagafasha. Umuntu utumiye ashobora kubona izina ry'umwana, ishuri n'amateka y'imikino ye, kandi agakoresha uburyo bw'umwana. Ntashobora kwemera ikintu mu mwanya wawe, gusubizayo ibyemejwe, gukosora, gusiba cyangwa gukuramo amakuru y'umwana, cyangwa gutumira abandi. Buri muntu yerekwa iri tangazo kandi agomba kwemeza ko ararisomye mbere y'uko atangira kubona. Ushobora gukuraho umuntu igihe cyose, na we ashobora guhagarara igihe cyose; uburenganzira buhita buhagarara. Niba konti yawe ifunzwe, uburenganzira bw'abandi buhagarikwa kugeza abakozi ba AkabaGO basuzumye ufite ububasha. Ntibwimurirwa undi muntu ku buryo bwikora.\n\nImpamvu: kugira ngo umwana wawe agire uruhare mu bikorwa byo kwiga, kandi abarimu n'ababyeyi bakurikirane iterambere hamwe.\n\nAmahitamo yawe: ushobora gukuraho ibyo wemeye igihe cyose, bigakura umwana mu ikalasi ako kanya. Ushobora kandi gusiba imyirondoro burundu.\n\n[Izindi ngingo (impamvu zemewe n'amategeko, igihe amakuru abikwa, aho abikwa, uburenganzira bwawe mu mategeko y'u Rwanda, n'uko wavugana natwe) zigomba kwandikwa no kwemezwa n'umunyamategeko w'umwuga mbere y'uko aya mabwiriza akoreshwa.]",
        ];

        // A new draft replaces the previous one; the old row is retired (never deleted) because consent records point at it.
        PolicyDocument::query()->where('type', PolicyDocument::TYPE_PRIVACY_NOTICE)->where('version', 'draft-0')->whereNull('retired_at')->update(['retired_at' => now()]);

        foreach ($notices as $locale => $body) {
            PolicyDocument::query()->firstOrCreate(
                ['type' => PolicyDocument::TYPE_PRIVACY_NOTICE, 'version' => 'draft-1', 'locale' => $locale],
                ['body' => $body, 'status' => PolicyDocument::STATUS_DRAFT],
            );
        }
    }
}
