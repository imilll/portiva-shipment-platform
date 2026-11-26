<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\DelaySetting;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Delay Threshold Settings
        $admin = User::create([
            'name' => 'Elena Vance',
            'email' => 'admin@portiva.io',
            'email_verified_at' => now(),
            'password' => Hash::make('Admin123!'),
            'role' => User::ROLE_ADMIN,
            'company_name' => 'PORTIVA Global HQ',
            'phone' => '+65 6123 8800',
            'is_active' => true,
        ]);

        DelaySetting::create([
            'grace_minutes' => 0,
            'low_max_hours' => 6.00,
            'medium_max_hours' => 24.00,
            'auto_flag_delay' => true,
            'default_timezone' => 'UTC',
            'updated_by' => $admin->id,
        ]);

        // 2. Logistics Operator & Customers
        $operator = User::create([
            'name' => 'Marcus Chen',
            'email' => 'operator@portiva.io',
            'email_verified_at' => now(),
            'password' => Hash::make('Operator123!'),
            'role' => User::ROLE_OPERATOR,
            'company_name' => 'PORTIVA Operations Command',
            'phone' => '+65 6123 8810',
            'is_active' => true,
        ]);

        $customers = [
            User::create([
                'name' => 'Nadia Kusuma',
                'email' => 'customer1@portiva.io',
                'email_verified_at' => now(),
                'password' => Hash::make('Customer123!'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Nusantara Precision Electronics',
                'phone' => '+62 21 5550 101',
                'is_active' => true,
            ]),
            User::create([
                'name' => 'Henrik Lindqvist',
                'email' => 'customer2@portiva.io',
                'email_verified_at' => now(),
                'password' => Hash::make('Customer123!'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Nordic MedTech Supply',
                'phone' => '+46 8 555 2040',
                'is_active' => true,
            ]),
            User::create([
                'name' => 'Sophia Takahashi',
                'email' => 'customer3@portiva.io',
                'email_verified_at' => now(),
                'password' => Hash::make('Customer123!'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Kansai Automotive Components',
                'phone' => '+81 3 5550 3090',
                'is_active' => true,
            ]),
        ];

        // 3. Carriers
        $carriers = [
            'maersk' => Carrier::create([
                'name' => 'Maersk Line Maritime',
                'code' => 'MAERSK',
                'service_type' => 'OCEAN',
                'contact_email' => 'ops@maersk-partner.example',
                'contact_phone' => '+45 33 63 33 63',
                'website' => 'https://www.maersk.com',
                'is_active' => true,
            ]),
            'dhl' => Carrier::create([
                'name' => 'DHL Global Air Freight',
                'code' => 'DHL-AIR',
                'service_type' => 'AIR',
                'contact_email' => 'airdesk@dhl-partner.example',
                'contact_phone' => '+49 228 1820',
                'website' => 'https://www.dhl.com',
                'is_active' => true,
            ]),
            'cosco' => Carrier::create([
                'name' => 'COSCO Pacific Shipping',
                'code' => 'COSCO',
                'service_type' => 'OCEAN',
                'contact_email' => 'dispatch@cosco-partner.example',
                'contact_phone' => '+86 21 6596 6105',
                'website' => 'https://lines.coscoshipping.com',
                'is_active' => true,
            ]),
            'fedex' => Carrier::create([
                'name' => 'FedEx Trade Express',
                'code' => 'FEDEX-INT',
                'service_type' => 'MULTIMODAL',
                'contact_email' => 'freight@fedex-partner.example',
                'contact_phone' => '+1 800 463 3339',
                'website' => 'https://www.fedex.com',
                'is_active' => true,
            ]),
            'kuehne' => Carrier::create([
                'name' => 'Kuehne+Nagel Overland',
                'code' => 'KN-ROAD',
                'service_type' => 'ROAD',
                'contact_email' => 'roadops@kn-partner.example',
                'contact_phone' => '+41 44 786 9511',
                'website' => 'https://home.kuehne-nagel.com',
                'is_active' => true,
            ]),
        ];

        // 4. Locations (real coordinates)
        $locations = [
            'IDJKT' => Location::create([
                'name' => 'Port of Tanjung Priok',
                'code' => 'IDJKT',
                'type' => 'PORT',
                'address' => 'Jl. Raya Pelabuhan No. 9, Tanjung Priok',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'latitude' => -6.1045000,
                'longitude' => 106.8806000,
                'timezone' => 'Asia/Jakarta',
                'is_active' => true,
            ]),
            'IDSUB' => Location::create([
                'name' => 'Tanjung Perak Terminal',
                'code' => 'IDSUB',
                'type' => 'PORT',
                'address' => 'Jl. Perak Timur No. 620',
                'city' => 'Surabaya',
                'country' => 'Indonesia',
                'latitude' => -7.1976000,
                'longitude' => 112.7336000,
                'timezone' => 'Asia/Jakarta',
                'is_active' => true,
            ]),
            'SGSIN' => Location::create([
                'name' => 'PSA Tuas Mega Port',
                'code' => 'SGSIN',
                'type' => 'PORT',
                'address' => '1 Harbour Drive, Tuas South',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'latitude' => 1.2644000,
                'longitude' => 103.6350000,
                'timezone' => 'Asia/Singapore',
                'is_active' => true,
            ]),
            'CNSHA' => Location::create([
                'name' => 'Shanghai Yangshan Deep-Water Port',
                'code' => 'CNSHA',
                'type' => 'PORT',
                'address' => 'Yangshan Port Area, Pudong',
                'city' => 'Shanghai',
                'country' => 'China',
                'latitude' => 30.6258000,
                'longitude' => 122.0631000,
                'timezone' => 'Asia/Shanghai',
                'is_active' => true,
            ]),
            'AEJEA' => Location::create([
                'name' => 'Jebel Ali Logistics Hub',
                'code' => 'AEJEA',
                'type' => 'HUB',
                'address' => 'Jebel Ali Free Zone',
                'city' => 'Dubai',
                'country' => 'United Arab Emirates',
                'latitude' => 24.9857000,
                'longitude' => 55.0273000,
                'timezone' => 'Asia/Dubai',
                'is_active' => true,
            ]),
            'NLRTM' => Location::create([
                'name' => 'Port of Rotterdam Maasvlakte II',
                'code' => 'NLRTM',
                'type' => 'PORT',
                'address' => 'Maasvlakteweg 951',
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'latitude' => 51.9554000,
                'longitude' => 4.0063000,
                'timezone' => 'Europe/Amsterdam',
                'is_active' => true,
            ]),
            'DEHAM' => Location::create([
                'name' => 'Hamburg Eurogate Terminal',
                'code' => 'DEHAM',
                'type' => 'PORT',
                'address' => 'Kurt-Eckelmann-Strasse 1',
                'city' => 'Hamburg',
                'country' => 'Germany',
                'latitude' => 53.5048000,
                'longitude' => 9.9182000,
                'timezone' => 'Europe/Berlin',
                'is_active' => true,
            ]),
            'JPHND' => Location::create([
                'name' => 'Tokyo Haneda Air Cargo Hub',
                'code' => 'JPHND',
                'type' => 'AIRPORT',
                'address' => 'Hanedakuko, Ota City',
                'city' => 'Tokyo',
                'country' => 'Japan',
                'latitude' => 35.5494000,
                'longitude' => 139.7798000,
                'timezone' => 'Asia/Tokyo',
                'is_active' => true,
            ]),
            'USLAX' => Location::create([
                'name' => 'Port of Los Angeles Pier 400',
                'code' => 'USLAX',
                'type' => 'PORT',
                'address' => '2500 Navy Way, Terminal Island',
                'city' => 'Los Angeles',
                'country' => 'United States',
                'latitude' => 33.7292000,
                'longitude' => -118.2620000,
                'timezone' => 'America/Los_Angeles',
                'is_active' => true,
            ]),
            'MYKUL' => Location::create([
                'name' => 'KLIA Cargo Distribution Center',
                'code' => 'MYKUL',
                'type' => 'WAREHOUSE',
                'address' => 'Free Commercial Zone, Sepang',
                'city' => 'Kuala Lumpur',
                'country' => 'Malaysia',
                'latitude' => 2.7456000,
                'longitude' => 101.7072000,
                'timezone' => 'Asia/Kuala_Lumpur',
                'is_active' => true,
            ]),
        ];

        $etaService = app(EtaService::class);
        $now = Carbon::now('UTC');

        // 5. Shipments with full lifecycles, items, events, and exceptions
        $shipmentDefinitions = [
            // 1. IN_TRANSIT + HIGH Delay + PORT_CONGESTION (Customer 1)
            [
                'shipment_number' => 'PTV-2026-1001',
                'reference_number' => 'PO-NPE-8841',
                'customer' => $customers[0],
                'carrier' => $carriers['maersk'],
                'origin' => $locations['IDJKT'],
                'destination' => $locations['NLRTM'],
                'cargo_type' => 'Semiconductor Modules',
                'expected_departure' => $now->copy()->subDays(12),
                'expected_arrival' => $now->copy()->addDays(2),
                'estimated_arrival' => $now->copy()->addDays(2)->addHours(36), // +36h => HIGH delay
                'status' => Shipment::STATUS_IN_TRANSIT,
                'description' => 'Temperature-controlled container of precision PCB assemblies.',
                'items' => [
                    ['sku' => 'NPE-PCB-900', 'name' => 'Industrial Logic Boards', 'quantity' => 24, 'unit' => 'PALLETS', 'weight' => 4200, 'volume' => 18.5, 'hs_code' => '8542.31.00'],
                    ['sku' => 'NPE-SNS-210', 'name' => 'Optical Sensor Arrays', 'quantity' => 16, 'unit' => 'CRATES', 'weight' => 1450, 'volume' => 6.2, 'hs_code' => '9031.80.00'],
                ],
                'events' => [
                    ['loc' => 'IDJKT', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -300, 'desc' => 'Export manifest registered in PORTIVA.'],
                    ['loc' => 'IDJKT', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -292, 'desc' => 'Container slot confirmed on MV Maersk Sentosa.'],
                    ['loc' => 'IDJKT', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'DEPARTURE', 'offset_hours' => -280, 'desc' => 'Sealed container gated in at Tanjung Priok Terminal 3.'],
                    ['loc' => 'SGSIN', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CHECKPOINT', 'offset_hours' => -210, 'desc' => 'Transshipment completed at PSA Tuas Mega Port.'],
                    ['loc' => 'AEJEA', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CHECKPOINT', 'offset_hours' => -72, 'desc' => 'Vessel berthed at Jebel Ali Hub; awaiting berth clearance due to congestion.'],
                ],
                'exception' => [
                    'type' => 'PORT_CONGESTION',
                    'severity' => 'HIGH',
                    'status' => ShipmentException::STATUS_INVESTIGATING,
                    'offset_hours' => -68,
                    'desc' => 'Berth queue congestion at Jebel Ali delayed onward Suez feeder connection by 36 hours.',
                ],
            ],

            // 2. IN_TRANSIT + MEDIUM Delay + WEATHER_DELAY (Customer 2)
            [
                'shipment_number' => 'PTV-2026-1002',
                'reference_number' => 'PO-NMT-4420',
                'customer' => $customers[1],
                'carrier' => $carriers['dhl'],
                'origin' => $locations['JPHND'],
                'destination' => $locations['DEHAM'],
                'cargo_type' => 'Medical Diagnostic Devices',
                'expected_departure' => $now->copy()->subDays(3),
                'expected_arrival' => $now->copy()->addHours(10),
                'estimated_arrival' => $now->copy()->addHours(22), // +12h => MEDIUM delay
                'status' => Shipment::STATUS_IN_TRANSIT,
                'description' => 'Priority air cargo for European hospital network.',
                'items' => [
                    ['sku' => 'MED-IMG-40', 'name' => 'Portable Ultrasound Units', 'quantity' => 12, 'unit' => 'CRATES', 'weight' => 980, 'volume' => 4.8, 'hs_code' => '9018.12.00'],
                ],
                'events' => [
                    ['loc' => 'JPHND', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -84, 'desc' => 'Air waybill created and cold-chain pre-conditioned.'],
                    ['loc' => 'JPHND', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -78, 'desc' => 'Cargo space confirmed on DHL Freighter D-ALFA.'],
                    ['loc' => 'JPHND', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'DEPARTURE', 'offset_hours' => -68, 'desc' => 'Accepted at Haneda International Cargo Terminal.'],
                    ['loc' => 'AEJEA', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CHECKPOINT', 'offset_hours' => -20, 'desc' => 'Technical refuel stop in Dubai; headwind rerouting added 12h transit buffer.'],
                ],
                'exception' => [
                    'type' => 'WEATHER_DELAY',
                    'severity' => 'MEDIUM',
                    'status' => ShipmentException::STATUS_OPEN,
                    'offset_hours' => -18,
                    'desc' => 'Severe North Atlantic jet stream turbulence forced southern corridor rerouting.',
                ],
            ],

            // 3. IN_TRANSIT + On-Time (Customer 3)
            [
                'shipment_number' => 'PTV-2026-1003',
                'reference_number' => 'PO-KAC-7719',
                'customer' => $customers[2],
                'carrier' => $carriers['cosco'],
                'origin' => $locations['CNSHA'],
                'destination' => $locations['USLAX'],
                'cargo_type' => 'Automotive Powertrain Parts',
                'expected_departure' => $now->copy()->subDays(8),
                'expected_arrival' => $now->copy()->addDays(5),
                'estimated_arrival' => $now->copy()->addDays(5)->subHours(2), // Ahead of schedule
                'status' => Shipment::STATUS_IN_TRANSIT,
                'description' => '40ft High-Cube container with EV inverter housings.',
                'items' => [
                    ['sku' => 'KAC-INV-550', 'name' => 'EV Power Inverter Housings', 'quantity' => 180, 'unit' => 'BOXES', 'weight' => 8400, 'volume' => 38.0, 'hs_code' => '8708.99.97'],
                ],
                'events' => [
                    ['loc' => 'CNSHA', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -204, 'desc' => 'Booking order initialized by Kansai Automotive.'],
                    ['loc' => 'CNSHA', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -196, 'desc' => 'FCL container allocated on COSCO Pacific Horizon.'],
                    ['loc' => 'CNSHA', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'DEPARTURE', 'offset_hours' => -188, 'desc' => 'Departed Yangshan Deep-Water Terminal.'],
                    ['loc' => 'JPHND', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CHECKPOINT', 'offset_hours' => -96, 'desc' => 'Cleared Yokohama/Tokyo coastal waypoint on schedule.'],
                ],
                'exception' => null,
            ],

            // 4. DELIVERED + On-Time (Customer 1)
            [
                'shipment_number' => 'PTV-2026-1004',
                'reference_number' => 'PO-NPE-8790',
                'customer' => $customers[0],
                'carrier' => $carriers['fedex'],
                'origin' => $locations['SGSIN'],
                'destination' => $locations['IDJKT'],
                'cargo_type' => 'Cleanroom Calibration Kits',
                'expected_departure' => $now->copy()->subDays(9),
                'expected_arrival' => $now->copy()->subDays(6),
                'estimated_arrival' => $now->copy()->subDays(6)->subHours(1),
                'actual_arrival' => $now->copy()->subDays(6)->subHours(1),
                'status' => Shipment::STATUS_DELIVERED,
                'description' => 'Express multimodal delivery of cleanroom instruments.',
                'items' => [
                    ['sku' => 'NPE-CAL-08', 'name' => 'Laser Metrology Kit', 'quantity' => 6, 'unit' => 'CRATES', 'weight' => 320, 'volume' => 1.4, 'hs_code' => '9031.49.00'],
                ],
                'events' => [
                    ['loc' => 'SGSIN', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -220, 'desc' => 'Shipment order registered.'],
                    ['loc' => 'SGSIN', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -212, 'desc' => 'Priority express booking confirmed.'],
                    ['loc' => 'SGSIN', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'DEPARTURE', 'offset_hours' => -205, 'desc' => 'Collected from Tuas facility.'],
                    ['loc' => 'MYKUL', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CHECKPOINT', 'offset_hours' => -175, 'desc' => 'Regional cross-dock sorting at KLIA Hub.'],
                    ['loc' => 'IDJKT', 'status' => Shipment::STATUS_DELIVERED, 'type' => 'ARRIVAL', 'offset_hours' => -145, 'desc' => 'Signed POD received by Nusantara Receiving Dock B.'],
                ],
                'exception' => null,
            ],

            // 5. DELIVERED + Resolved Exception + LOW Delay (Customer 2)
            [
                'shipment_number' => 'PTV-2026-1005',
                'reference_number' => 'PO-NMT-4399',
                'customer' => $customers[1],
                'carrier' => $carriers['kuehne'],
                'origin' => $locations['DEHAM'],
                'destination' => $locations['NLRTM'],
                'cargo_type' => 'Sterile Surgical Consumables',
                'expected_departure' => $now->copy()->subDays(7),
                'expected_arrival' => $now->copy()->subDays(5),
                'estimated_arrival' => $now->copy()->subDays(5)->addHours(4),
                'actual_arrival' => $now->copy()->subDays(5)->addHours(4), // +4h => LOW delay
                'status' => Shipment::STATUS_DELIVERED,
                'description' => 'Overland Euro-corridor refrigerated truckload.',
                'items' => [
                    ['sku' => 'NMT-SRG-91', 'name' => 'Sterile Catheter Packs', 'quantity' => 45, 'unit' => 'PALLETS', 'weight' => 5600, 'volume' => 24.0, 'hs_code' => '9018.39.00'],
                ],
                'events' => [
                    ['loc' => 'DEHAM', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -172, 'desc' => 'Overland dispatch scheduled.'],
                    ['loc' => 'DEHAM', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -168, 'desc' => 'Reefer trailer KN-884 assigned.'],
                    ['loc' => 'DEHAM', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'DEPARTURE', 'offset_hours' => -162, 'desc' => 'Loaded at Hamburg Eurogate Terminal.'],
                    ['loc' => 'DEHAM', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CUSTOMS', 'offset_hours' => -140, 'desc' => 'Minor commercial invoice mismatch resolved at border check.'],
                    ['loc' => 'NLRTM', 'status' => Shipment::STATUS_DELIVERED, 'type' => 'ARRIVAL', 'offset_hours' => -116, 'desc' => 'Delivered to Rotterdam Distribution Annex.'],
                ],
                'exception' => [
                    'type' => 'DOCUMENTATION_ISSUE',
                    'severity' => 'LOW',
                    'status' => ShipmentException::STATUS_RESOLVED,
                    'offset_hours' => -142,
                    'resolved_offset_hours' => -138,
                    'resolution_notes' => 'Updated EUR.1 movement certificate uploaded and verified by customs broker.',
                    'desc' => 'Customs inspector requested revised HS tariff line on commercial invoice.',
                ],
            ],

            // 6. IN_TRANSIT + CUSTOMS_HOLD + LOW Delay (Customer 1)
            [
                'shipment_number' => 'PTV-2026-1006',
                'reference_number' => 'PO-NPE-8852',
                'customer' => $customers[0],
                'carrier' => $carriers['dhl'],
                'origin' => $locations['CNSHA'],
                'destination' => $locations['IDSUB'],
                'cargo_type' => 'Lithium Battery Packs',
                'expected_departure' => $now->copy()->subDays(2),
                'expected_arrival' => $now->copy()->addHours(18),
                'estimated_arrival' => $now->copy()->addHours(21), // +3h => LOW delay
                'status' => Shipment::STATUS_IN_TRANSIT,
                'description' => 'UN3480 dangerous goods compliant air freight.',
                'items' => [
                    ['sku' => 'NPE-BAT-34', 'name' => 'Industrial Li-Ion Cells', 'quantity' => 30, 'unit' => 'BOXES', 'weight' => 740, 'volume' => 2.1, 'hs_code' => '8507.60.00', 'is_hazardous' => true],
                ],
                'events' => [
                    ['loc' => 'CNSHA', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -56, 'desc' => 'DG declaration validated.'],
                    ['loc' => 'CNSHA', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -50, 'desc' => 'Air charter space locked.'],
                    ['loc' => 'CNSHA', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'DEPARTURE', 'offset_hours' => -44, 'desc' => 'Cargo uplifted from Shanghai.'],
                    ['loc' => 'MYKUL', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CUSTOMS', 'offset_hours' => -10, 'desc' => 'Held briefly for transit DG inspection at KLIA Cargo Hub.'],
                ],
                'exception' => [
                    'type' => 'CUSTOMS_HOLD',
                    'severity' => 'MEDIUM',
                    'status' => ShipmentException::STATUS_OPEN,
                    'offset_hours' => -9,
                    'desc' => 'Awaiting customs dangerous-goods transit endorsement at KLIA.',
                ],
            ],

            // 7. PICKED_UP + DAMAGED Exception (Customer 3)
            [
                'shipment_number' => 'PTV-2026-1007',
                'reference_number' => 'PO-KAC-7730',
                'customer' => $customers[2],
                'carrier' => $carriers['fedex'],
                'origin' => $locations['JPHND'],
                'destination' => $locations['SGSIN'],
                'cargo_type' => 'Precision CNC Tooling',
                'expected_departure' => $now->copy()->subDays(1),
                'expected_arrival' => $now->copy()->addDays(2),
                'estimated_arrival' => $now->copy()->addDays(3), // +24h => MEDIUM delay (<=24h or >24? exactly 24h => MEDIUM!)
                'status' => Shipment::STATUS_PICKED_UP,
                'description' => 'High-value CNC spindles in shock-monitored crates.',
                'items' => [
                    ['sku' => 'KAC-CNC-12', 'name' => 'Carbide Milling Spindles', 'quantity' => 8, 'unit' => 'CRATES', 'weight' => 1120, 'volume' => 3.5, 'hs_code' => '8466.10.00'],
                ],
                'events' => [
                    ['loc' => 'JPHND', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -32, 'desc' => 'Shipment manifested.'],
                    ['loc' => 'JPHND', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -26, 'desc' => 'FedEx Priority Cargo booking confirmed.'],
                    ['loc' => 'JPHND', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'CHECKPOINT', 'offset_hours' => -14, 'desc' => 'Picked up at origin; outer wooden crate #3 showed forklift impact mark.'],
                ],
                'exception' => [
                    'type' => 'DAMAGED',
                    'severity' => 'CRITICAL',
                    'status' => ShipmentException::STATUS_INVESTIGATING,
                    'offset_hours' => -12,
                    'desc' => 'Outer packaging of Crate #3 damaged during tarmac transfer; shock sensor inspection underway.',
                ],
            ],

            // 8. BOOKED (Customer 2)
            [
                'shipment_number' => 'PTV-2026-1008',
                'reference_number' => 'PO-NMT-4455',
                'customer' => $customers[1],
                'carrier' => $carriers['maersk'],
                'origin' => $locations['NLRTM'],
                'destination' => $locations['USLAX'],
                'cargo_type' => 'Laboratory Centrifuges',
                'expected_departure' => $now->copy()->addDays(1),
                'expected_arrival' => $now->copy()->addDays(14),
                'estimated_arrival' => $now->copy()->addDays(14),
                'status' => Shipment::STATUS_BOOKED,
                'description' => 'Scheduled transatlantic ocean freight.',
                'items' => [
                    ['sku' => 'NMT-LAB-88', 'name' => 'Benchtop Refrigerated Centrifuges', 'quantity' => 14, 'unit' => 'PALLETS', 'weight' => 2800, 'volume' => 12.4, 'hs_code' => '8421.19.20'],
                ],
                'events' => [
                    ['loc' => 'NLRTM', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -18, 'desc' => 'Booking request created.'],
                    ['loc' => 'NLRTM', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -6, 'desc' => 'Equipment released and vessel slot confirmed at Maasvlakte II.'],
                ],
                'exception' => null,
            ],

            // 9. CREATED (Customer 3)
            [
                'shipment_number' => 'PTV-2026-1009',
                'reference_number' => 'PO-KAC-7780',
                'customer' => $customers[2],
                'carrier' => $carriers['cosco'],
                'origin' => $locations['IDSUB'],
                'destination' => $locations['CNSHA'],
                'cargo_type' => 'Alloy Wheel Castings',
                'expected_departure' => $now->copy()->addDays(2),
                'expected_arrival' => $now->copy()->addDays(10),
                'estimated_arrival' => $now->copy()->addDays(10),
                'status' => Shipment::STATUS_CREATED,
                'description' => 'New export shipment awaiting carrier booking confirmation.',
                'items' => [
                    ['sku' => 'KAC-WHL-22', 'name' => 'Forged Aluminum Rims', 'quantity' => 60, 'unit' => 'PALLETS', 'weight' => 9200, 'volume' => 34.0, 'hs_code' => '8708.70.95'],
                ],
                'events' => [
                    ['loc' => 'IDSUB', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -3, 'desc' => 'Shipment record created and awaiting carrier allocation.'],
                ],
                'exception' => null,
            ],

            // 10. IN_TRANSIT + MISROUTED (Customer 1)
            [
                'shipment_number' => 'PTV-2026-1010',
                'reference_number' => 'PO-NPE-8890',
                'customer' => $customers[0],
                'carrier' => $carriers['fedex'],
                'origin' => $locations['MYKUL'],
                'destination' => $locations['JPHND'],
                'cargo_type' => 'Display Controller ICs',
                'expected_departure' => $now->copy()->subDays(4),
                'expected_arrival' => $now->copy()->subHours(6),
                'estimated_arrival' => $now->copy()->addHours(24), // +30h => HIGH delay
                'status' => Shipment::STATUS_IN_TRANSIT,
                'description' => 'Express electronics consignment.',
                'items' => [
                    ['sku' => 'NPE-DSP-14', 'name' => 'OLED Driver ICs', 'quantity' => 20, 'unit' => 'BOXES', 'weight' => 410, 'volume' => 1.6, 'hs_code' => '8542.39.00'],
                ],
                'events' => [
                    ['loc' => 'MYKUL', 'status' => Shipment::STATUS_CREATED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -105, 'desc' => 'Consignment registered.'],
                    ['loc' => 'MYKUL', 'status' => Shipment::STATUS_BOOKED, 'type' => 'STATUS_UPDATE', 'offset_hours' => -98, 'desc' => 'Express air booking confirmed.'],
                    ['loc' => 'MYKUL', 'status' => Shipment::STATUS_PICKED_UP, 'type' => 'DEPARTURE', 'offset_hours' => -90, 'desc' => 'Departed Kuala Lumpur Hub.'],
                    ['loc' => 'CNSHA', 'status' => Shipment::STATUS_IN_TRANSIT, 'type' => 'CHECKPOINT', 'offset_hours' => -22, 'desc' => 'Pallet inadvertently loaded onto Shanghai sort flight; re-forwarding to Tokyo Haneda.'],
                ],
                'exception' => [
                    'type' => 'MISROUTED',
                    'severity' => 'HIGH',
                    'status' => ShipmentException::STATUS_OPEN,
                    'offset_hours' => -21,
                    'desc' => 'Unit load device routed to Shanghai Pudong instead of Tokyo Haneda; recovery flight booked.',
                ],
            ],
        ];

        foreach ($shipmentDefinitions as $def) {
            $totalWeight = collect($def['items'])->sum('weight');
            $totalVolume = collect($def['items'])->sum('volume');
            $lastEventLocCode = $def['events'][count($def['events']) - 1]['loc'];

            $shipment = Shipment::create([
                'shipment_number' => $def['shipment_number'],
                'reference_number' => $def['reference_number'],
                'customer_id' => $def['customer']->id,
                'carrier_id' => $def['carrier']->id,
                'origin_location_id' => $def['origin']->id,
                'destination_location_id' => $def['destination']->id,
                'current_location_id' => $locations[$lastEventLocCode]->id,
                'created_by' => $operator->id,
                'cargo_type' => $def['cargo_type'],
                'total_weight' => $totalWeight,
                'total_volume' => $totalVolume,
                'expected_departure' => $def['expected_departure'],
                'expected_arrival' => $def['expected_arrival'],
                'estimated_arrival' => $def['estimated_arrival'],
                'actual_departure' => in_array($def['status'], [Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_DELIVERED], true)
                    ? $def['expected_departure']->copy()->addMinutes(20)
                    : null,
                'actual_arrival' => $def['actual_arrival'] ?? null,
                'status' => $def['status'],
                'description' => $def['description'],
            ]);

            foreach ($def['items'] as $item) {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'sku' => $item['sku'],
                    'name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'weight' => $item['weight'],
                    'volume' => $item['volume'],
                    'hs_code' => $item['hs_code'],
                    'is_hazardous' => $item['is_hazardous'] ?? false,
                ]);
            }

            foreach ($def['events'] as $eventDef) {
                $loc = $locations[$eventDef['loc']];
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'location_id' => $loc->id,
                    'created_by' => $operator->id,
                    'event_type' => $eventDef['type'],
                    'shipment_status' => $eventDef['status'],
                    'event_timestamp' => $now->copy()->addHours($eventDef['offset_hours']),
                    'location_name' => $loc->fullLabel(),
                    'latitude' => $loc->latitude,
                    'longitude' => $loc->longitude,
                    'description' => $eventDef['desc'],
                    'is_exception' => false,
                ]);
            }

            if ($def['exception']) {
                $exDef = $def['exception'];
                $loc = $locations[$lastEventLocCode];
                $detectedAt = $now->copy()->addHours($exDef['offset_hours']);

                $exEvent = TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'location_id' => $loc->id,
                    'created_by' => $operator->id,
                    'event_type' => 'EXCEPTION',
                    'shipment_status' => $shipment->status,
                    'event_timestamp' => $detectedAt,
                    'location_name' => $loc->fullLabel(),
                    'latitude' => $loc->latitude,
                    'longitude' => $loc->longitude,
                    'description' => "[{$exDef['type']} | {$exDef['severity']}] {$exDef['desc']}",
                    'is_exception' => true,
                ]);

                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'tracking_event_id' => $exEvent->id,
                    'reported_by' => $operator->id,
                    'assigned_to' => $operator->id,
                    'resolved_by' => $exDef['status'] === ShipmentException::STATUS_RESOLVED ? $operator->id : null,
                    'exception_type' => $exDef['type'],
                    'severity' => $exDef['severity'],
                    'status' => $exDef['status'],
                    'description' => $exDef['desc'],
                    'resolution_notes' => $exDef['resolution_notes'] ?? null,
                    'detected_at' => $detectedAt,
                    'resolved_at' => isset($exDef['resolved_offset_hours'])
                        ? $now->copy()->addHours($exDef['resolved_offset_hours'])
                        : null,
                ]);
            }

            // Recalculate ETA & delay deterministically (without sending duplicate seed notifications)
            $etaService->recalculateForShipment($shipment, $operator, false);

            AuditLog::create([
                'user_id' => $operator->id,
                'action' => 'SHIPMENT_CREATED',
                'entity_type' => 'Shipment',
                'entity_id' => $shipment->id,
                'entity_label' => $shipment->shipment_number,
                'new_values' => [
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->status,
                    'carrier' => $def['carrier']->code,
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PORTIVA-Seeder/1.0',
            ]);
        }

        // 6. Seed realistic notifications & admin audit logs
        $delayedShipments = Shipment::where('is_delayed', true)->get();
        foreach ($delayedShipments as $delayed) {
            AppNotification::create([
                'user_id' => $delayed->customer_id,
                'shipment_id' => $delayed->id,
                'type' => 'SHIPMENT_DELAYED',
                'severity' => $delayed->delay_severity === 'HIGH' ? 'CRITICAL' : 'WARNING',
                'title' => "Delay Alert ({$delayed->delay_severity}): {$delayed->shipment_number}",
                'message' => $delayed->delay_reason,
                'action_url' => '/shipments/'.$delayed->id,
                'is_read' => false,
            ]);

            AppNotification::create([
                'user_id' => $operator->id,
                'shipment_id' => $delayed->id,
                'type' => 'SHIPMENT_DELAYED',
                'severity' => $delayed->delay_severity === 'HIGH' ? 'CRITICAL' : 'WARNING',
                'title' => "Operational Delay ({$delayed->delay_severity}): {$delayed->shipment_number}",
                'message' => $delayed->delay_reason,
                'action_url' => '/shipments/'.$delayed->id,
                'is_read' => false,
            ]);
        }

        $openExceptions = ShipmentException::with('shipment')->where('status', '!=', ShipmentException::STATUS_RESOLVED)->get();
        foreach ($openExceptions as $ex) {
            AppNotification::create([
                'user_id' => $admin->id,
                'shipment_id' => $ex->shipment_id,
                'type' => 'EXCEPTION_OPENED',
                'severity' => in_array($ex->severity, ['HIGH', 'CRITICAL'], true) ? 'CRITICAL' : 'WARNING',
                'title' => "{$ex->exception_type}: {$ex->shipment->shipment_number}",
                'message' => $ex->description,
                'action_url' => '/exceptions',
                'is_read' => false,
            ]);
        }

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'DELAY_SETTINGS_UPDATED',
            'entity_type' => 'DelaySetting',
            'entity_id' => 1,
            'entity_label' => 'Global Delay Thresholds',
            'new_values' => ['grace_minutes' => 0, 'low_max_hours' => 6, 'medium_max_hours' => 24],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PORTIVA-Seeder/1.0',
        ]);
    }
}
