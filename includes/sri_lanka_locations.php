<?php
// Complete list of Sri Lanka Provinces (9), Districts (25), and major cities/towns

function sri_lanka_locations(): array
{
    return [
        'Western' => [
            'Colombo' => [
                'Colombo 01 (Fort)', 'Colombo 02 (Slave Island)', 'Colombo 03 (Kollupitiya)',
                'Colombo 04 (Bambalapitiya)', 'Colombo 05 (Havelock Town)', 'Colombo 06 (Wellawatte)',
                'Colombo 07 (Cinnamon Gardens)', 'Colombo 08 (Borella)', 'Colombo 09 (Dematagoda)',
                'Colombo 10 (Maradana)', 'Colombo 11 (Pettah)', 'Colombo 12 (Hulftsdorp)',
                'Colombo 13 (Kotahena)', 'Colombo 14 (Grandpass)', 'Colombo 15 (Modara)',
                'Dehiwala', 'Mount Lavinia', 'Moratuwa', 'Nugegoda', 'Maharagama',
                'Kottawa', 'Pannipitiya', 'Homagama', 'Battaramulla', 'Rajagiriya',
                'Sri Jayawardenepura Kotte', 'Malabe', 'Kaduwela', 'Kolonnawa', 'Piliyandala',
                'Boralesgamuwa', 'Kesbewa', 'Padukka', 'Avissawella', 'Hanwella',
            ],
            'Gampaha' => [
                'Gampaha', 'Negombo', 'Ja-Ela', 'Wattala', 'Kelaniya', 'Kiribathgoda',
                'Kadawatha', 'Ragama', 'Kandana', 'Minuwangoda', 'Katunayake', 'Seeduwa',
                'Veyangoda', 'Nittambuwa', 'Mirigama', 'Divulapitiya', 'Attanagalla',
                'Dompe', 'Biyagama', 'Peliyagoda', 'Ganemulla', 'Yakkala',
            ],
            'Kalutara' => [
                'Kalutara', 'Panadura', 'Horana', 'Beruwala', 'Aluthgama', 'Wadduwa',
                'Bandaragama', 'Matugama', 'Agalawatta', 'Bulathsinhala', 'Ingiriya',
                'Dodangoda', 'Payagala', 'Maggona', 'Bentota (North)',
            ],
        ],
        'Central' => [
            'Kandy' => [
                'Kandy', 'Peradeniya', 'Katugastota', 'Gampola', 'Nawalapitiya',
                'Kundasale', 'Digana', 'Pilimatalawa', 'Kadugannawa', 'Akurana',
                'Wattegama', 'Teldeniya', 'Gelioya', 'Harispattuwa', 'Hasalaka',
            ],
            'Matale' => [
                'Matale', 'Dambulla', 'Sigiriya', 'Galewela', 'Ukuwela',
                'Rattota', 'Naula', 'Pallepola', 'Laggala', 'Yatawatta',
            ],
            'Nuwara Eliya' => [
                'Nuwara Eliya', 'Hatton', 'Talawakele', 'Ginigathena', 'Nanu Oya',
                'Maskeliya', 'Norwood', 'Kotagala', 'Ragala', 'Walapane', 'Ramboda',
            ],
        ],
        'Southern' => [
            'Galle' => [
                'Galle', 'Ambalangoda', 'Hikkaduwa', 'Elpitiya', 'Bentota',
                'Karapitiya', 'Ahangama', 'Habaraduwa', 'Unawatuna', 'Baddegama',
                'Imaduwa', 'Neluwa', 'Udugama', 'Balapitiya', 'Koggala',
            ],
            'Matara' => [
                'Matara', 'Weligama', 'Mirissa', 'Akuressa', 'Dikwella',
                'Kamburupitiya', 'Hakmana', 'Deniyaya', 'Devinuwara', 'Kekanadura',
                'Gandara', 'Morawaka',
            ],
            'Hambantota' => [
                'Hambantota', 'Tangalle', 'Tissamaharama', 'Ambalantota', 'Beliatta',
                'Walasmulla', 'Sooriyawewa', 'Kataragama (South)', 'Weeraketiya', 'Ranna',
            ],
        ],
        'Northern' => [
            'Jaffna' => [
                'Jaffna', 'Nallur', 'Chavakachcheri', 'Point Pedro', 'Valvettithurai',
                'Kankesanthurai', 'Kopay', 'Chunnakam', 'Karainagar', 'Kayts', 'Tellippalai',
            ],
            'Kilinochchi' => [
                'Kilinochchi', 'Paranthan', 'Pallai', 'Pooneryn', 'Kandawalai',
            ],
            'Mannar' => [
                'Mannar', 'Thalaimannar', 'Pesalai', 'Madhu', 'Nanattan', 'Murunkan',
            ],
            'Vavuniya' => [
                'Vavuniya', 'Cheddikulam', 'Nedunkeni', 'Omanthai', 'Puliyankulam',
            ],
            'Mullaitivu' => [
                'Mullaitivu', 'Oddusuddan', 'Puthukkudiyiruppu', 'Mankulam', 'Mallavi',
            ],
        ],
        'Eastern' => [
            'Batticaloa' => [
                'Batticaloa', 'Kattankudy', 'Eravur', 'Valaichchenai', 'Kalkudah',
                'Kaluwanchikudy', 'Oddamavadi', 'Chenkalady', 'Vakarai',
            ],
            'Ampara' => [
                'Ampara', 'Kalmunai', 'Sainthamaruthu', 'Akkaraipattu', 'Sammanturai',
                'Pottuvil', 'Arugam Bay', 'Uhana', 'Dehiattakandiya', 'Maha Oya',
            ],
            'Trincomalee' => [
                'Trincomalee', 'Kinniya', 'Kantale', 'Mutur', 'Nilaveli',
                'Kuchchaveli', 'Seruvila', 'Thambalagamuwa', 'China Bay',
            ],
        ],
        'North Western' => [
            'Kurunegala' => [
                'Kurunegala', 'Kuliyapitiya', 'Narammala', 'Pannala', 'Wariyapola',
                'Mawathagama', 'Polgahawela', 'Alawwa', 'Nikaweratiya', 'Galgamuwa',
                'Ibbagamuwa', 'Dambadeniya', 'Melsiripura', 'Hettipola',
            ],
            'Puttalam' => [
                'Puttalam', 'Chilaw', 'Wennappuwa', 'Marawila', 'Nattandiya',
                'Dankotuwa', 'Anamaduwa', 'Kalpitiya', 'Madampe', 'Norochcholai',
            ],
        ],
        'North Central' => [
            'Anuradhapura' => [
                'Anuradhapura', 'Kekirawa', 'Mihintale', 'Thambuttegama', 'Eppawala',
                'Medawachchiya', 'Nochchiyagama', 'Talawa', 'Kahatagasdigiliya', 'Habarana',
            ],
            'Polonnaruwa' => [
                'Polonnaruwa', 'Kaduruwela', 'Hingurakgoda', 'Medirigiriya', 'Minneriya',
                'Bakamuna', 'Aralaganwila', 'Welikanda', 'Giritale',
            ],
        ],
        'Uva' => [
            'Badulla' => [
                'Badulla', 'Bandarawela', 'Ella', 'Haputale', 'Welimada',
                'Mahiyanganaya', 'Passara', 'Hali-Ela', 'Diyatalawa', 'Demodara',
            ],
            'Monaragala' => [
                'Monaragala', 'Wellawaya', 'Bibile', 'Buttala', 'Kataragama',
                'Siyambalanduwa', 'Thanamalwila', 'Okkampitiya', 'Medagama',
            ],
        ],
        'Sabaragamuwa' => [
            'Ratnapura' => [
                'Ratnapura', 'Balangoda', 'Embilipitiya', 'Pelmadulla', 'Eheliyagoda',
                'Kuruwita', 'Kahawatta', 'Rakwana', 'Godakawela', 'Kalawana', 'Nivitigala',
            ],
            'Kegalle' => [
                'Kegalle', 'Mawanella', 'Warakapola', 'Rambukkana', 'Ruwanwella',
                'Dehiowita', 'Deraniyagala', 'Yatiyanthota', 'Galigamuwa', 'Aranayaka',
            ],
        ],
    ];
}
