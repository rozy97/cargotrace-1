<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. System Settings (Group Configuration)
        $settings = [
            ['key' => 'delay_threshold_hours', 'value' => '12', 'description' => 'Group alert threshold in hours before triggering a formal delay alert notification.'],
            ['key' => 'delay_low_max_hours', 'value' => '6', 'description' => 'Maximum delay hours classified as LOW severity.'],
            ['key' => 'delay_medium_max_hours', 'value' => '24', 'description' => 'Maximum delay hours classified as MEDIUM severity (above this is HIGH).'],
            ['key' => 'group_kpi_target', 'value' => 'on_time_delivery_rate', 'description' => 'Primary operational KPI target for the Control Tower dashboard.'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 2. Users (Admin, Operator, Customers)
        $admin = User::updateOrCreate(
            ['email' => 'admin@cargotrace.test'],
            [
                'name' => 'Elena Vance',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'company_name' => 'CargoTrace Global HQ',
                'phone' => '+62-21-555-0100',
            ]
        );

        $operator = User::updateOrCreate(
            ['email' => 'operator@cargotrace.test'],
            [
                'name' => 'Marcus Chen',
                'password' => Hash::make('password'),
                'role' => User::ROLE_OPERATOR,
                'company_name' => 'CargoTrace Ops Center',
                'phone' => '+62-21-555-0101',
            ]
        );

        $customer1 = User::updateOrCreate(
            ['email' => 'customer@cargotrace.test'],
            [
                'name' => 'Nadia Kusuma',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Nusantara Agri Export',
                'phone' => '+62-812-8800-1122',
            ]
        );

        $customer2 = User::updateOrCreate(
            ['email' => 'customer2@cargotrace.test'],
            [
                'name' => 'Hendrik Van Dijk',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'EuroTech Components BV',
                'phone' => '+31-10-555-0199',
            ]
        );

        // 3. Carriers
        $maersk = Carrier::updateOrCreate(['code' => 'MAEU'], [
            'name' => 'Maersk Line',
            'mode' => 'SEA',
            'contact_email' => 'ops@maersk.example.com',
            'is_active' => true,
        ]);

        $dhl = Carrier::updateOrCreate(['code' => 'DHLG'], [
            'name' => 'DHL Global Forwarding',
            'mode' => 'AIR',
            'contact_email' => 'airfreight@dhl.example.com',
            'is_active' => true,
        ]);

        $cma = Carrier::updateOrCreate(['code' => 'CMAC'], [
            'name' => 'CMA CGM Group',
            'mode' => 'SEA',
            'contact_email' => 'support@cmacgm.example.com',
            'is_active' => true,
        ]);

        $sqc = Carrier::updateOrCreate(['code' => 'SQCG'], [
            'name' => 'Singapore Airlines Cargo',
            'mode' => 'AIR',
            'contact_email' => 'cargo@singaporeair.example.com',
            'is_active' => true,
        ]);

        // 4. Locations (Southeast Asia -> Europe & Hubs)
        $jkt = Location::updateOrCreate(['code' => 'IDJKT'], [
            'name' => 'Port of Tanjung Priok',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1045000,
            'longitude' => 106.8804000,
        ]);

        $sub = Location::updateOrCreate(['code' => 'IDSUB'], [
            'name' => 'Port of Tanjung Perak',
            'type' => 'PORT',
            'city' => 'Surabaya',
            'country' => 'Indonesia',
            'latitude' => -7.1994000,
            'longitude' => 112.7336000,
        ]);

        $sin = Location::updateOrCreate(['code' => 'SGSIN'], [
            'name' => 'PSA Singapore Terminal',
            'type' => 'PORT',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
        ]);

        $dxb = Location::updateOrCreate(['code' => 'AEDXB'], [
            'name' => 'Jebel Ali Logistics Hub',
            'type' => 'HUB',
            'city' => 'Dubai',
            'country' => 'UAE',
            'latitude' => 24.9857000,
            'longitude' => 55.0273000,
        ]);

        $rtm = Location::updateOrCreate(['code' => 'NLRTM'], [
            'name' => 'Port of Rotterdam',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.9244000,
            'longitude' => 4.4777000,
        ]);

        $ham = Location::updateOrCreate(['code' => 'DEHAM'], [
            'name' => 'Port of Hamburg',
            'type' => 'PORT',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'latitude' => 53.5461000,
            'longitude' => 9.9661000,
        ]);

        $etaService = app(EtaService::class);

        // 5. Realistic Shipments
        $shipmentsData = [
            [
                'shipment_number' => 'CT-20261120-A101',
                'customer_id' => $customer1->id,
                'carrier_id' => $maersk->id,
                'origin_location_id' => $jkt->id,
                'destination_location_id' => $rtm->id,
                'cargo_type' => 'Specialty Coffee Beans (20ft FCL)',
                'total_weight_kg' => 18400.00,
                'total_volume_cbm' => 28.50,
                'expected_departure_at' => now()->subDays(10),
                'expected_arrival_at' => now()->addDays(4),
                'estimated_arrival_at' => now()->addDays(4)->addHours(18), // MEDIUM delay (18h)
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'notes' => 'Temperature-controlled container #MSKU-902184.',
                'events' => [
                    ['status' => 'CREATED', 'loc' => $jkt, 'offset_days' => -11, 'desc' => 'Booking order registered for Tanjung Priok to Rotterdam.'],
                    ['status' => 'BOOKED', 'loc' => $jkt, 'offset_days' => -10, 'desc' => 'Space confirmed on vessel Maersk Semarang V.412W.'],
                    ['status' => 'PICKED_UP', 'loc' => $jkt, 'offset_days' => -9, 'desc' => 'Container gated in at Tanjung Priok Terminal 3.'],
                    ['status' => 'IN_TRANSIT', 'loc' => $sin, 'offset_days' => -7, 'desc' => 'Transshipment completed at PSA Singapore Terminal.'],
                    ['status' => 'IN_TRANSIT', 'loc' => $dxb, 'offset_days' => -2, 'desc' => 'Vessel berthed at Jebel Ali Hub; customs inspection queued.'],
                ],
                'items' => [
                    ['sku' => 'COF-GAYO-01', 'description' => 'Aceh Gayo Arabica Green Beans', 'quantity' => 200, 'weight_kg' => 12000, 'volume_cbm' => 18.0, 'hs_code' => '0901.11'],
                    ['sku' => 'COF-TOR-02', 'description' => 'Toraja Specialty Robusta', 'quantity' => 100, 'weight_kg' => 6400, 'volume_cbm' => 10.5, 'hs_code' => '0901.12'],
                ],
            ],
            [
                'shipment_number' => 'CT-20261122-B204',
                'customer_id' => $customer1->id,
                'carrier_id' => $dhl->id,
                'origin_location_id' => $jkt->id,
                'destination_location_id' => $ham->id,
                'cargo_type' => 'Precision Medical Sensors',
                'total_weight_kg' => 1250.00,
                'total_volume_cbm' => 4.20,
                'expected_departure_at' => now()->subDays(3),
                'expected_arrival_at' => now()->addDays(1),
                'estimated_arrival_at' => now()->addDays(1)->subHours(2), // On time
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'notes' => 'Priority air freight.',
                'events' => [
                    ['status' => 'CREATED', 'loc' => $jkt, 'offset_days' => -4, 'desc' => 'Air waybill created in CargoTrace.'],
                    ['status' => 'BOOKED', 'loc' => $jkt, 'offset_days' => -3, 'desc' => 'DHL Air Freight slot confirmed.'],
                    ['status' => 'PICKED_UP', 'loc' => $jkt, 'offset_days' => -2, 'desc' => 'Cargo picked up from Jakarta warehouse.'],
                    ['status' => 'IN_TRANSIT', 'loc' => $sin, 'offset_days' => -1, 'desc' => 'Departed Singapore Changi Air Hub en route to Hamburg.'],
                ],
                'items' => [
                    ['sku' => 'MED-SNS-88', 'description' => 'Optical Pulse Oximeter Modules', 'quantity' => 50, 'weight_kg' => 1250, 'volume_cbm' => 4.2, 'hs_code' => '9018.19'],
                ],
            ],
            [
                'shipment_number' => 'CT-20261110-C309',
                'customer_id' => $customer1->id,
                'carrier_id' => $cma->id,
                'origin_location_id' => $sub->id,
                'destination_location_id' => $rtm->id,
                'cargo_type' => 'Teak Furniture & Crafts',
                'total_weight_kg' => 14200.00,
                'total_volume_cbm' => 33.00,
                'expected_departure_at' => now()->subDays(22),
                'expected_arrival_at' => now()->subDays(2),
                'estimated_arrival_at' => now()->subDays(2),
                'actual_delivery_at' => now()->subDays(2),
                'current_status' => Shipment::STATUS_DELIVERED,
                'notes' => 'Delivered on schedule with clean POD.',
                'events' => [
                    ['status' => 'CREATED', 'loc' => $sub, 'offset_days' => -23, 'desc' => 'Shipment registered at Surabaya.'],
                    ['status' => 'BOOKED', 'loc' => $sub, 'offset_days' => -22, 'desc' => 'Vessel booking confirmed with CMA CGM.'],
                    ['status' => 'PICKED_UP', 'loc' => $sub, 'offset_days' => -21, 'desc' => 'Container loaded onto vessel at Tanjung Perak.'],
                    ['status' => 'IN_TRANSIT', 'loc' => $sin, 'offset_days' => -16, 'desc' => 'Passed Singapore Strait hub.'],
                    ['status' => 'DELIVERED', 'loc' => $rtm, 'offset_days' => -2, 'desc' => 'POD signed at Rotterdam Maasvlakte Terminal.'],
                ],
                'items' => [
                    ['sku' => 'FUR-TEK-10', 'description' => 'Handcrafted Indoor Teak Tables', 'quantity' => 40, 'weight_kg' => 14200, 'volume_cbm' => 33.0, 'hs_code' => '9403.60'],
                ],
            ],
            [
                'shipment_number' => 'CT-20261115-D412',
                'customer_id' => $customer2->id,
                'carrier_id' => $maersk->id,
                'origin_location_id' => $sin->id,
                'destination_location_id' => $ham->id,
                'cargo_type' => 'Semiconductor Wafer Equipment',
                'total_weight_kg' => 9800.00,
                'total_volume_cbm' => 19.40,
                'expected_departure_at' => now()->subDays(12),
                'expected_arrival_at' => now()->addDays(2),
                'estimated_arrival_at' => now()->addDays(3)->addHours(14), // HIGH delay (38h)
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'notes' => 'Shock-monitored crated equipment.',
                'events' => [
                    ['status' => 'CREATED', 'loc' => $sin, 'offset_days' => -13, 'desc' => 'Shipment order created for EuroTech BV.'],
                    ['status' => 'BOOKED', 'loc' => $sin, 'offset_days' => -12, 'desc' => 'Maersk container allocation locked.'],
                    ['status' => 'PICKED_UP', 'loc' => $sin, 'offset_days' => -11, 'desc' => 'Gate-in at PSA Singapore.'],
                    ['status' => 'IN_TRANSIT', 'loc' => $dxb, 'offset_days' => -4, 'desc' => 'Delayed due to port congestion at Jebel Ali transshipment.'],
                ],
                'items' => [
                    ['sku' => 'SEMI-LIT-09', 'description' => 'Cleanroom Lithography Sub-assemblies', 'quantity' => 12, 'weight_kg' => 9800, 'volume_cbm' => 19.4, 'hs_code' => '8486.20'],
                ],
            ],
            [
                'shipment_number' => 'CT-20261127-E515',
                'customer_id' => $customer1->id,
                'carrier_id' => $sqc->id,
                'origin_location_id' => $jkt->id,
                'destination_location_id' => $rtm->id,
                'cargo_type' => 'Pharmaceutical Cold-Chain',
                'total_weight_kg' => 840.00,
                'total_volume_cbm' => 3.10,
                'expected_departure_at' => now()->addDays(1),
                'expected_arrival_at' => now()->addDays(4),
                'estimated_arrival_at' => now()->addDays(4)->addHours(4), // LOW delay (4h)
                'current_status' => Shipment::STATUS_BOOKED,
                'notes' => 'Maintain 2C-8C cold chain.',
                'events' => [
                    ['status' => 'CREATED', 'loc' => $jkt, 'offset_days' => -1, 'desc' => 'Cold-chain shipment registered.'],
                    ['status' => 'BOOKED', 'loc' => $jkt, 'offset_days' => 0, 'desc' => 'Air cargo space booked on SQ Cargo.'],
                ],
                'items' => [
                    ['sku' => 'PHM-VAC-44', 'description' => 'Insulated Biologics Containers', 'quantity' => 24, 'weight_kg' => 840, 'volume_cbm' => 3.1, 'hs_code' => '3002.15'],
                ],
            ],
            [
                'shipment_number' => 'CT-20261128-F618',
                'customer_id' => $customer2->id,
                'carrier_id' => $dhl->id,
                'origin_location_id' => $rtm->id,
                'destination_location_id' => $jkt->id,
                'cargo_type' => 'Industrial Automation Valves',
                'total_weight_kg' => 3200.00,
                'total_volume_cbm' => 8.50,
                'expected_departure_at' => now()->addDays(2),
                'expected_arrival_at' => now()->addDays(7),
                'estimated_arrival_at' => now()->addDays(7),
                'current_status' => Shipment::STATUS_CREATED,
                'notes' => 'Awaiting carrier booking confirmation.',
                'events' => [
                    ['status' => 'CREATED', 'loc' => $rtm, 'offset_days' => 0, 'desc' => 'Shipment order created in Rotterdam.'],
                ],
                'items' => [
                    ['sku' => 'IND-VLV-21', 'description' => 'High-Pressure Pneumatic Valves', 'quantity' => 80, 'weight_kg' => 3200, 'volume_cbm' => 8.5, 'hs_code' => '8481.80'],
                ],
            ],
        ];

        $createdShipments = [];

        foreach ($shipmentsData as $sData) {
            $events = $sData['events'];
            $items = $sData['items'];
            unset($sData['events'], $sData['items']);

            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => $sData['shipment_number']],
                $sData
            );

            $etaService->recalculateAndSave($shipment);

            if ($shipment->items()->count() === 0) {
                foreach ($items as $item) {
                    ShipmentItem::create(array_merge($item, ['shipment_id' => $shipment->id]));
                }
            }

            if ($shipment->trackingEvents()->count() === 0) {
                foreach ($events as $ev) {
                    $loc = $ev['loc'];
                    TrackingEvent::create([
                        'shipment_id' => $shipment->id,
                        'status' => $ev['status'],
                        'location_id' => $loc->id,
                        'location_name' => "{$loc->name} ({$loc->code})",
                        'latitude' => $loc->latitude,
                        'longitude' => $loc->longitude,
                        'occurred_at' => now()->addDays($ev['offset_days']),
                        'description' => $ev['desc'],
                        'created_by' => $operator->id,
                    ]);
                }
            }

            $createdShipments[$shipment->shipment_number] = $shipment;
        }

        // 6. Exceptions (OPEN, INVESTIGATING, RESOLVED)
        if (ShipmentException::count() === 0) {
            $s1 = $createdShipments['CT-20261120-A101'];
            $s4 = $createdShipments['CT-20261115-D412'];
            $s3 = $createdShipments['CT-20261110-C309'];

            ShipmentException::create([
                'shipment_id' => $s1->id,
                'type' => 'CUSTOMS_HOLD',
                'severity' => 'HIGH',
                'status' => 'OPEN',
                'title' => 'Phytosanitary Certificate Verification at Jebel Ali',
                'description' => 'Customs authorities requested secondary inspection of coffee export phytosanitary certificate.',
                'detected_at' => now()->subHours(16),
                'reported_by' => $operator->id,
            ]);

            ShipmentException::create([
                'shipment_id' => $s4->id,
                'type' => 'PORT_CONGESTION',
                'severity' => 'CRITICAL',
                'status' => 'INVESTIGATING',
                'title' => 'Berth Congestion Delay at Transshipment Hub',
                'description' => 'Severe vessel queue at Jebel Ali Terminal causing 38-hour berthing delay.',
                'detected_at' => now()->subDays(2),
                'reported_by' => $operator->id,
            ]);

            ShipmentException::create([
                'shipment_id' => $s3->id,
                'type' => 'DOCUMENTATION_ISSUE',
                'severity' => 'LOW',
                'status' => 'RESOLVED',
                'title' => 'Minor Bill of Lading Consignee Typo',
                'description' => 'Consignee postal code corrected prior to Rotterdam customs clearance.',
                'resolution_notes' => 'Amended manifest submitted and approved by port customs.',
                'detected_at' => now()->subDays(5),
                'resolved_at' => now()->subDays(4)->addHours(6),
                'reported_by' => $operator->id,
                'resolved_by' => $admin->id,
            ]);
        }

        // 7. Notifications
        if (Notification::count() === 0) {
            Notification::create([
                'user_id' => $customer1->id,
                'shipment_id' => $createdShipments['CT-20261120-A101']->id,
                'title' => 'Exception Alert: CT-20261120-A101',
                'message' => 'HIGH CUSTOMS_HOLD: Phytosanitary Certificate Verification at Jebel Ali',
                'type' => Notification::TYPE_EXCEPTION_ALERT,
            ]);

            Notification::create([
                'user_id' => $customer1->id,
                'shipment_id' => $createdShipments['CT-20261120-A101']->id,
                'title' => 'Delay Alert: CT-20261120-A101',
                'message' => 'Estimated arrival exceeds expected arrival by 18.00 hours (Severity: MEDIUM).',
                'type' => Notification::TYPE_DELAY_ALERT,
            ]);

            Notification::create([
                'user_id' => $customer2->id,
                'shipment_id' => $createdShipments['CT-20261115-D412']->id,
                'title' => 'Exception Alert: CT-20261115-D412',
                'message' => 'CRITICAL PORT_CONGESTION: Berth Congestion Delay at Transshipment Hub',
                'type' => Notification::TYPE_EXCEPTION_ALERT,
            ]);
        }

        // 8. Initial Audit Log
        if (AuditLog::count() === 0) {
            AuditLog::create([
                'user_id' => $admin->id,
                'action' => 'SYSTEM_SEEDED',
                'auditable_type' => SystemSetting::class,
                'auditable_id' => 1,
                'old_values' => null,
                'new_values' => ['delay_threshold_hours' => 12, 'group_kpi_target' => 'on_time_delivery_rate'],
                'ip_address' => '127.0.0.1',
            ]);
        }

        // 9. Extended Realistic Logistics Dataset (Additional Customers, Carriers, Ports, Shipments)
        $customer3 = User::updateOrCreate(
            ['email' => 'customer3@cargotrace.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'PT Indo Elektronik Tbk',
                'phone' => '+62-21-555-0880',
            ]
        );

        $customer4 = User::updateOrCreate(
            ['email' => 'customer4@cargotrace.test'],
            [
                'name' => 'Clara Weber',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Global Retail GmbH',
                'phone' => '+49-40-555-0244',
            ]
        );

        $hlcu = Carrier::updateOrCreate(['code' => 'HLCU'], [
            'name' => 'Hapag-Lloyd AG',
            'mode' => 'SEA',
            'contact_email' => 'ops@hapag-lloyd.example.com',
            'is_active' => true,
        ]);

        $fxtn = Carrier::updateOrCreate(['code' => 'FXTN'], [
            'name' => 'FedEx Trade Networks',
            'mode' => 'AIR',
            'contact_email' => 'air@fedex-trade.example.com',
            'is_active' => true,
        ]);

        $anr = Location::updateOrCreate(['code' => 'BEANR'], [
            'name' => 'Port of Antwerp-Bruges',
            'type' => 'PORT',
            'city' => 'Antwerp',
            'country' => 'Belgium',
            'latitude' => 51.2636000,
            'longitude' => 4.3532000,
        ]);

        $fxt = Location::updateOrCreate(['code' => 'GBFXT'], [
            'name' => 'Port of Felixstowe',
            'type' => 'PORT',
            'city' => 'Felixstowe',
            'country' => 'United Kingdom',
            'latitude' => 51.9542000,
            'longitude' => 1.3095000,
        ]);

        $pkg = Location::updateOrCreate(['code' => 'MYPKG'], [
            'name' => 'Port Klang',
            'type' => 'PORT',
            'city' => 'Klang',
            'country' => 'Malaysia',
            'latitude' => 3.0004000,
            'longitude' => 101.3928000,
        ]);

        $lch = Location::updateOrCreate(['code' => 'THLCH'], [
            'name' => 'Laem Chabang Port',
            'type' => 'PORT',
            'city' => 'Chonburi',
            'country' => 'Thailand',
            'latitude' => 13.0827000,
            'longitude' => 100.8830000,
        ]);

        $extendedShipments = [
            [
                'shipment_number' => 'CT-20261110-G701',
                'customer_id' => $customer3->id,
                'carrier_id' => $hlcu->id,
                'origin_location_id' => $jkt->id,
                'destination_location_id' => $anr->id,
                'cargo_type' => 'Semiconductor Assembly Kits',
                'total_weight_kg' => 6400.00,
                'total_volume_cbm' => 14.20,
                'expected_departure_at' => now()->subDays(18),
                'expected_arrival_at' => now()->subDays(3),
                'estimated_arrival_at' => now()->subDays(3),
                'current_status' => Shipment::STATUS_DELIVERED,
                'sku' => 'ELEC-SEMI-900',
                'item_name' => 'PCB Controller Modules',
                'item_qty' => 320,
                'waypoint' => ['name' => 'Port Said Suez Canal', 'lat' => 31.2653, 'lng' => 32.3019],
            ],
            [
                'shipment_number' => 'CT-20261112-H702',
                'customer_id' => $customer4->id,
                'carrier_id' => $fxtn->id,
                'origin_location_id' => $sin->id,
                'destination_location_id' => $fxt->id,
                'cargo_type' => 'Retail Apparel Collection',
                'total_weight_kg' => 3200.00,
                'total_volume_cbm' => 11.00,
                'expected_departure_at' => now()->subDays(6),
                'expected_arrival_at' => now()->addDays(1),
                'estimated_arrival_at' => now()->addDays(1)->addHours(8),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'sku' => 'APP-WIN-440',
                'item_name' => 'Winter Outerwear Cartons',
                'item_qty' => 240,
                'waypoint' => ['name' => 'Dubai Air Cargo Hub', 'lat' => 25.2532, 'lng' => 55.3657],
                'exception' => [
                    'type' => 'WEATHER_DELAY',
                    'severity' => 'MEDIUM',
                    'status' => 'INVESTIGATING',
                    'title' => 'North Atlantic Storm Rerouting',
                    'description' => 'Cargo flight rerouted due to severe turbulence advisory.',
                ],
            ],
            [
                'shipment_number' => 'CT-20261114-J703',
                'customer_id' => $customer1->id,
                'carrier_id' => $cma->id,
                'origin_location_id' => $sub->id,
                'destination_location_id' => $ham->id,
                'cargo_type' => 'Natural Rubber Bales (40ft HC)',
                'total_weight_kg' => 22100.00,
                'total_volume_cbm' => 54.00,
                'expected_departure_at' => now()->subDays(11),
                'expected_arrival_at' => now()->addDays(6),
                'estimated_arrival_at' => now()->addDays(6)->addHours(4),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'sku' => 'RUB-SIR20-500',
                'item_name' => 'SIR-20 Crumb Rubber Pallets',
                'item_qty' => 50,
                'waypoint' => ['name' => 'Colombo Transshipment Terminal', 'lat' => 6.9497, 'lng' => 79.8528],
            ],
            [
                'shipment_number' => 'CT-20261116-K704',
                'customer_id' => $customer2->id,
                'carrier_id' => $maersk->id,
                'origin_location_id' => $pkg->id,
                'destination_location_id' => $rtm->id,
                'cargo_type' => 'Industrial Hydraulic Valves',
                'total_weight_kg' => 11200.00,
                'total_volume_cbm' => 21.50,
                'expected_departure_at' => now()->subDays(16),
                'expected_arrival_at' => now()->subDays(1),
                'estimated_arrival_at' => now()->subDays(1),
                'current_status' => Shipment::STATUS_DELIVERED,
                'sku' => 'HYD-VLV-310',
                'item_name' => 'High-Pressure Steel Valves',
                'item_qty' => 85,
                'waypoint' => ['name' => 'Port of Salalah', 'lat' => 16.9355, 'lng' => 54.0056],
            ],
            [
                'shipment_number' => 'CT-20261118-L705',
                'customer_id' => $customer3->id,
                'carrier_id' => $sqc->id,
                'origin_location_id' => $lch->id,
                'destination_location_id' => $anr->id,
                'cargo_type' => 'Automotive Battery Cells',
                'total_weight_kg' => 4800.00,
                'total_volume_cbm' => 9.80,
                'expected_departure_at' => now()->subDays(4),
                'expected_arrival_at' => now()->addDays(2),
                'estimated_arrival_at' => now()->addDays(3)->addHours(6),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'sku' => 'BAT-LFP-880',
                'item_name' => 'Lithium Iron Phosphate Modules',
                'item_qty' => 160,
                'waypoint' => ['name' => 'Doha Hamad Cargo Terminal', 'lat' => 25.2731, 'lng' => 51.6081],
                'exception' => [
                    'type' => 'DOCUMENTATION_ISSUE',
                    'severity' => 'HIGH',
                    'status' => 'OPEN',
                    'title' => 'DG UN3480 Safety Sheet Verification',
                    'description' => 'Dangerous Goods declaration awaiting carrier compliance sign-off.',
                ],
            ],
            [
                'shipment_number' => 'CT-20261121-M706',
                'customer_id' => $customer4->id,
                'carrier_id' => $dhl->id,
                'origin_location_id' => $jkt->id,
                'destination_location_id' => $fxt->id,
                'cargo_type' => 'Smart Home Appliances',
                'total_weight_kg' => 5100.00,
                'total_volume_cbm' => 16.40,
                'expected_departure_at' => now()->subDays(2),
                'expected_arrival_at' => now()->addDays(5),
                'estimated_arrival_at' => now()->addDays(5),
                'current_status' => Shipment::STATUS_PICKED_UP,
                'sku' => 'HOM-APPL-210',
                'item_name' => 'Inverter Air Purifiers',
                'item_qty' => 420,
                'waypoint' => ['name' => 'Soekarno-Hatta Cargo Village', 'lat' => -6.1256, 'lng' => 106.6559],
            ],
            [
                'shipment_number' => 'CT-20261123-N707',
                'customer_id' => $customer1->id,
                'carrier_id' => $hlcu->id,
                'origin_location_id' => $pkg->id,
                'destination_location_id' => $ham->id,
                'cargo_type' => 'Organic Palm Kernel Cake',
                'total_weight_kg' => 24000.00,
                'total_volume_cbm' => 33.00,
                'expected_departure_at' => now()->addDay(),
                'expected_arrival_at' => now()->addDays(19),
                'estimated_arrival_at' => now()->addDays(19),
                'current_status' => Shipment::STATUS_BOOKED,
                'sku' => 'AGR-PKC-100',
                'item_name' => 'Bulk Bagged Palm Kernel',
                'item_qty' => 48,
                'waypoint' => null,
            ],
            [
                'shipment_number' => 'CT-20261124-P708',
                'customer_id' => $customer2->id,
                'carrier_id' => $fxtn->id,
                'origin_location_id' => $sin->id,
                'destination_location_id' => $anr->id,
                'cargo_type' => 'Precision Optical Lenses',
                'total_weight_kg' => 820.00,
                'total_volume_cbm' => 2.40,
                'expected_departure_at' => now()->subDays(12),
                'expected_arrival_at' => now()->subDays(5),
                'estimated_arrival_at' => now()->subDays(5),
                'current_status' => Shipment::STATUS_DELIVERED,
                'sku' => 'OPT-LNS-770',
                'item_name' => 'Industrial Camera Lenses',
                'item_qty' => 95,
                'waypoint' => ['name' => 'Brussels Cargo Hub', 'lat' => 50.9014, 'lng' => 4.4844],
            ],
            [
                'shipment_number' => 'CT-20261126-Q709',
                'customer_id' => $customer3->id,
                'carrier_id' => $maersk->id,
                'origin_location_id' => $lch->id,
                'destination_location_id' => $rtm->id,
                'cargo_type' => 'Solar Inverter Cabinets',
                'total_weight_kg' => 14500.00,
                'total_volume_cbm' => 29.00,
                'expected_departure_at' => now()->subDays(7),
                'expected_arrival_at' => now()->addDays(9),
                'estimated_arrival_at' => now()->addDays(10)->addHours(14),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'sku' => 'SOL-INV-650',
                'item_name' => '3-Phase Grid Inverters',
                'item_qty' => 75,
                'waypoint' => ['name' => 'Port of Jeddah', 'lat' => 21.4858, 'lng' => 39.1925],
                'exception' => [
                    'type' => 'PORT_CONGESTION',
                    'severity' => 'HIGH',
                    'status' => 'OPEN',
                    'title' => 'Red Sea Feeder Vessel Queuing',
                    'description' => 'Feeder vessel waiting for berth slot at Jeddah Islamic Port.',
                ],
            ],
            [
                'shipment_number' => 'CT-20261128-R710',
                'customer_id' => $customer4->id,
                'carrier_id' => $cma->id,
                'origin_location_id' => $sub->id,
                'destination_location_id' => $fxt->id,
                'cargo_type' => 'Teak Outdoor Furniture',
                'total_weight_kg' => 16800.00,
                'total_volume_cbm' => 58.00,
                'expected_departure_at' => now()->addDays(3),
                'expected_arrival_at' => now()->addDays(24),
                'estimated_arrival_at' => now()->addDays(24),
                'current_status' => Shipment::STATUS_CREATED,
                'sku' => 'FUR-TEK-120',
                'item_name' => 'FSC Certified Patio Sets',
                'item_qty' => 110,
                'waypoint' => null,
            ],
        ];

        foreach ($extendedShipments as $item) {
            if (Shipment::where('shipment_number', $item['shipment_number'])->exists()) {
                continue;
            }

            $shipment = Shipment::create([
                'shipment_number' => $item['shipment_number'],
                'customer_id' => $item['customer_id'],
                'carrier_id' => $item['carrier_id'],
                'origin_location_id' => $item['origin_location_id'],
                'destination_location_id' => $item['destination_location_id'],
                'cargo_type' => $item['cargo_type'],
                'total_weight_kg' => $item['total_weight_kg'],
                'total_volume_cbm' => $item['total_volume_cbm'],
                'expected_departure_at' => $item['expected_departure_at'],
                'expected_arrival_at' => $item['expected_arrival_at'],
                'estimated_arrival_at' => $item['estimated_arrival_at'],
                'current_status' => $item['current_status'],
            ]);

            $etaService->evaluate($shipment);
            $shipment->save();

            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'sku' => $item['sku'],
                'description' => $item['item_name'],
                'quantity' => $item['item_qty'],
                'weight_kg' => $item['total_weight_kg'],
                'volume_cbm' => $item['total_volume_cbm'],
            ]);

            $originLoc = Location::find($item['origin_location_id']);
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => Shipment::STATUS_CREATED,
                'location_name' => $originLoc->name,
                'latitude' => $originLoc->latitude,
                'longitude' => $originLoc->longitude,
                'description' => 'Shipment order registered in Control Tower.',
                'occurred_at' => $item['expected_departure_at']->copy()->subDays(2),
                'created_by' => $operator->id,
            ]);

            if ($item['waypoint']) {
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => $item['current_status'],
                    'location_name' => $item['waypoint']['name'],
                    'latitude' => $item['waypoint']['lat'],
                    'longitude' => $item['waypoint']['lng'],
                    'description' => "Checkpoint recorded at {$item['waypoint']['name']}.",
                    'occurred_at' => now()->subHours(6),
                    'created_by' => $operator->id,
                ]);
            }

            if (! empty($item['exception'])) {
                $ex = $item['exception'];
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'type' => $ex['type'],
                    'severity' => $ex['severity'],
                    'status' => $ex['status'],
                    'title' => $ex['title'],
                    'description' => $ex['description'],
                    'detected_at' => now()->subHours(10),
                    'reported_by' => $operator->id,
                ]);

                Notification::create([
                    'user_id' => $item['customer_id'],
                    'shipment_id' => $shipment->id,
                    'title' => "Exception Alert: {$shipment->shipment_number}",
                    'message' => "{$ex['severity']} {$ex['type']}: {$ex['title']}",
                    'type' => Notification::TYPE_EXCEPTION_ALERT,
                ]);
            }
        }
    }
}
