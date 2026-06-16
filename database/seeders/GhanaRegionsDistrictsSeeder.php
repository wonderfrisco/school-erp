<?php

namespace Database\Seeders;

use App\Models\GhanaDistrict;
use App\Models\GhanaRegion;
use Illuminate\Database\Seeder;

class GhanaRegionsDistrictsSeeder extends Seeder
{
    public function run(): void
    {
        $regionsData = [
            'Greater Accra' => [
                'code' => 'GA',
                'districts' => [
                    'Accra Metropolitan', 'Tema Metropolitan', 'Ga East Municipal',
                    'Ga West Municipal', 'Ga South Municipal', 'Ga Central Municipal',
                    'Adenta Municipal', 'Ledzokuku Municipal', 'Krowor Municipal',
                    'Ashaiman Municipal', 'Adentan Municipal', 'La-Nkwantanang-Madina',
                    'Shai Osudoku', 'Ningo Prampram', 'Ningo-Prampram District',
                    'La-Dade-Kotopon Municipal', 'Korle-Klottey Municipal',
                ],
            ],
            'Ashanti' => [
                'code' => 'AS',
                'districts' => [
                    'Kumasi Metropolitan', 'Obuasi Municipal', 'Asokore Mampong Municipal',
                    'Kwabre East Municipal', 'Ejisu Municipal', 'Bosomtwe District',
                    'Atwima Kwanwoma District', 'Atwima Nwabiagya Municipal',
                    'Atwima Mponua District', 'Bekwai Municipal', 'Amansie Central',
                    'Amansie South', 'Amansie West', 'Adansi Asokwa',
                    'Adansi North', 'Adansi South', 'Sekyere East',
                    'Sekyere Kumawu', 'Sekyere Afram Plains', 'Sekyere Central',
                    'Mampong Municipal', 'Asante Akim Central Municipal',
                    'Asante Akim North', 'Asante Akim South', 'Afigya Kwabre South',
                    'Juaben Municipal', 'Offinso Municipal', 'Offinso North',
                ],
            ],
            'Western' => [
                'code' => 'WN',
                'districts' => [
                    'Sekondi-Takoradi Metropolitan', 'Ahanta West Municipal',
                    'Effia Kwesimintsim Municipal', 'Sekondi-Takoradi Metropolitan',
                    'Nzema East Municipal', 'Ellembelle District',
                    'Jomoro Municipal', 'Tarkwa-Nsuaem Municipal',
                    'Wassa Amenfi East Municipal', 'Wassa Amenfi Central',
                    'Wassa Amenfi West', 'Wassa East', 'Prestea Huni Valley',
                    'Mpohor District', 'Shama District',
                ],
            ],
            'Central' => [
                'code' => 'CR',
                'districts' => [
                    'Cape Coast Metropolitan', 'Komenda-Edina-Eguafo-Abirem Municipal',
                    'Mfantsiman Municipal', 'Abura-Asebu-Kwamankese',
                    'Assin North Municipal', 'Assin South', 'Assin Fosu Municipal',
                    'Agona West Municipal', 'Agona East', 'Gomoa Central',
                    'Gomoa East', 'Gomoa West', 'Effutu Municipal',
                    'Upper Denkyira East Municipal', 'Upper Denkyira West',
                    'Lower Denkyira East Municipal', 'Twifo-Atti-Morkwa',
                    'Twifo Hemang Lower Denkyira', 'Ekumfi District',
                    'Ajumako-Enyan-Esiam', 'Asikuma-Odoben-Brakwa',
                ],
            ],
            'Eastern' => [
                'code' => 'ER',
                'districts' => [
                    'New Juaben Municipal', 'Koforidua Metropolitan',
                    'Kwahu East', 'Kwahu West Municipal', 'Kwahu South',
                    'Kwahu Afram Plains North', 'Kwahu Afram Plains South',
                    'Birim Central Municipal', 'Birim South', 'Birim North',
                    'West Akim Municipal', 'East Akim Municipal',
                    'Atiwa West', 'Atiwa East', 'Fanteakwa North',
                    'Fanteakwa South', 'Akuapem North Municipal',
                    'Akuapem South', 'Akyemansa', 'Denkyembour',
                    'Nsawam-Adoagyiri Municipal', 'Suhum Municipal',
                    'Asuogyaman', 'Lower Manya Krobo Municipal',
                    'Upper Manya Krobo', 'Yilo Krobo Municipal',
                ],
            ],
            'Volta' => [
                'code' => 'VL',
                'districts' => [
                    'Ho Municipal', 'Hohoe Municipal', 'Keta Municipal',
                    'Kpando Municipal', 'Akatsi North', 'Akatsi South',
                    'South Tongu', 'North Tongu', 'Volta Metropolitan',
                    'Anloga', 'Adaklu', 'Afadzato South',
                    'Biakoye', 'Jasikan', 'Kadjebi', 'Krachi East',
                    'Krachi Nchumuru', 'Krachi West', 'Nkwanta North',
                    'Nkwanta South',
                ],
            ],
            'Northern' => [
                'code' => 'NR',
                'districts' => [
                    'Tamale Metropolitan', 'Sagnarigu Municipal', 'Nanton Municipal',
                    'Mion', 'Tolon', 'Kumbungu', 'Savelugu Municipal',
                    'Karaga', 'Gushegu Municipal', 'Zabzugu',
                    'Tatale-Sangule', 'Yendi Municipal', 'Mion District',
                    'Nanumba North Municipal', 'Nanumba South',
                    'Bole Municipal', 'Central Gonja', 'East Gonja Municipal',
                    'West Gonja Municipal', 'North Gonja',
                ],
            ],
            'Upper East' => [
                'code' => 'UE',
                'districts' => [
                    'Bolgatanga Municipal', 'Bongo', 'Builsa North Municipal',
                    'Builsa South', 'Kassena-Nankana Municipal',
                    'Kassena-Nankana West', 'Talensi', 'Nabdam',
                    'Bawku Municipal', 'Bawku West', 'Garu',
                    'Tempane', 'Binduri', 'Pusiga', 'Zebilla',
                ],
            ],
            'Upper West' => [
                'code' => 'UW',
                'districts' => [
                    'Wa Municipal', 'Wa East', 'Wa West', 'Nadowli-Kaleo',
                    'Daffiama-Bussie-Issa', 'Jirapa Municipal',
                    'Lambussie Karni', 'Lawra Municipal', 'Nandom Municipal',
                    'Sissala East Municipal', 'Sissala West',
                ],
            ],
            'Brong-Ahafo' => [
                'code' => 'BA',
                'districts' => [
                    'Sunyani Municipal', 'Sunyani West', 'Berekum East Municipal',
                    'Berekum West', 'Dormaa Municipal', 'Dormaa East',
                    'Dormaa West', 'Jaman North', 'Jaman South',
                    'Techiman Municipal', 'Nkoranza North', 'Nkoranza South',
                    'Atebubu-Amantin Municipal', 'Pru East', 'Pru West',
                    'Sene East', 'Sene West', 'Kintampo North Municipal',
                    'Kintampo South', 'Tain', 'Wenchi Municipal',
                    'Tano North Municipal', 'Tano South Municipal',
                    'Asutifi North', 'Asutifi South',
                ],
            ],
            'Oti' => [
                'code' => 'OT',
                'districts' => [
                    'Jasikan', 'Kadjebi', 'Krachi East', 'Krachi Nchumuru',
                    'Krachi West', 'Nkwanta North', 'Nkwanta South', 'Guan',
                ],
            ],
            'Bono East' => [
                'code' => 'BE',
                'districts' => [
                    'Techiman Municipal', 'Techiman North', 'Nkoranza North',
                    'Nkoranza South', 'Atebubu-Amantin Municipal', 'Pru East',
                    'Pru West', 'Sene East', 'Sene West', 'Kintampo North Municipal',
                    'Kintampo South',
                ],
            ],
            'Ahafo' => [
                'code' => 'AH',
                'districts' => [
                    'Asunafo North Municipal', 'Asunafo South', 'Asutifi North',
                    'Asutifi South', 'Tano North Municipal', 'Tano South Municipal',
                ],
            ],
            'Savannah' => [
                'code' => 'SV',
                'districts' => [
                    'Bole Municipal', 'Central Gonja', 'East Gonja Municipal',
                    'West Gonja Municipal', 'North Gonja', 'Sawla-Tuna-Kalba',
                ],
            ],
            'North East' => [
                'code' => 'NE',
                'districts' => [
                    'Mamprugu Moaduri', 'West Mamprusi Municipal', 'East Mamprusi Municipal',
                    'Nalerigu-Gambaga Municipal', 'Bunkpurugu-Nakpayili',
                    'Chereponi', 'Yunyoo-Nasuan',
                ],
            ],
            'Western North' => [
                'code' => 'WN2',
                'districts' => [
                    'Aowin Municipal', 'Bia East', 'Bia West',
                    'Bibiani-Anhwiaso-Bekwai Municipal', 'Bodi',
                    'Juaboso', 'Sefwi Akontombra', 'Sefwi Wiawso Municipal',
                    'Suaman',
                ],
            ],
        ];

        foreach ($regionsData as $regionName => $data) {
            $region = GhanaRegion::firstOrCreate(
                ['name' => $regionName],
                ['code' => $data['code']]
            );

            foreach ($data['districts'] as $districtName) {
                GhanaDistrict::firstOrCreate([
                    'ghana_region_id' => $region->id,
                    'name'            => $districtName,
                ]);
            }
        }

        $this->command->info('Ghana regions and districts seeded: ' . count($regionsData) . ' regions.');
    }
}
