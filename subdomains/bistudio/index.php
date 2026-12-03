<?php
// Bastion Store — order-information IDOR.
// Ref: HackerOne #287789 (Bohemia Interactive store). GET /order/<id>?confirmed=true
// returns the order JSON by its numeric id with no ownership check, leaking other
// customers' order data (IP address, items, totals, payment note). Order ids are
// sequential, so an attacker iterates the id to read anyone's order.

session_start();
const SEED_V = 5;

// ── Database ────────────────────────────────────────────────────────────────
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'KrazePlanet';
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($db_host, $db_user, $db_pass);
if ($db->connect_error) { http_response_code(500); die('Service unavailable'); }
$db->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db->select_db($db_name);
$db->set_charset('utf8mb4');

$db->query("CREATE TABLE IF NOT EXISTS lab_store_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$db->query("CREATE TABLE IF NOT EXISTS lab_store_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    payment_method_id INT NOT NULL DEFAULT 1,
    transaction_id VARCHAR(40) NOT NULL DEFAULT '',
    order_status_id INT NOT NULL DEFAULT 5,
    currency_code VARCHAR(6) NOT NULL DEFAULT 'EUR',
    currency_symbol VARCHAR(6) NOT NULL DEFAULT '€',
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    bill_email VARCHAR(190) NOT NULL DEFAULT '',
    bill_name VARCHAR(120) NOT NULL DEFAULT '',
    bill_address VARCHAR(200) NOT NULL DEFAULT '',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    tax DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    note VARCHAR(255) NOT NULL DEFAULT '',
    items_json MEDIUMTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$db->query("CREATE TABLE IF NOT EXISTS lab_store_products (
    id INT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    game VARCHAR(40) NOT NULL DEFAULT '',
    category VARCHAR(30) NOT NULL DEFAULT '',
    color VARCHAR(40) NOT NULL DEFAULT '',
    price DECIMAL(10,2) NOT NULL,
    compare_at DECIMAL(10,2) DEFAULT NULL,
    image VARCHAR(60) NOT NULL,
    sizes VARCHAR(60) NOT NULL DEFAULT 'One size',
    stock INT NOT NULL DEFAULT 50,
    badge VARCHAR(20) NOT NULL DEFAULT '',
    listed TINYINT(1) NOT NULL DEFAULT 1,
    sort INT NOT NULL DEFAULT 0,
    description TEXT,
    materials TEXT
)");
$db->query("CREATE TABLE IF NOT EXISTS lab_store_meta (k VARCHAR(40) PRIMARY KEY, v VARCHAR(255) NOT NULL)");
foreach (["phone VARCHAR(40) NOT NULL DEFAULT ''", "country VARCHAR(2) NOT NULL DEFAULT 'CZ'", "address_line VARCHAR(160) NOT NULL DEFAULT ''",
          "city VARCHAR(80) NOT NULL DEFAULT ''", "postcode VARCHAR(20) NOT NULL DEFAULT ''", "newsletter TINYINT(1) NOT NULL DEFAULT 0"] as $c) {
    $db->query("ALTER TABLE lab_store_users ADD COLUMN IF NOT EXISTS $c");
}
foreach (["user_agent VARCHAR(255) NOT NULL DEFAULT ''", "ship_name VARCHAR(120) NOT NULL DEFAULT ''", "ship_line1 VARCHAR(160) NOT NULL DEFAULT ''",
          "ship_city VARCHAR(80) NOT NULL DEFAULT ''", "ship_postcode VARCHAR(20) NOT NULL DEFAULT ''", "ship_country VARCHAR(2) NOT NULL DEFAULT ''",
          "ship_phone VARCHAR(40) NOT NULL DEFAULT ''", "ship_method VARCHAR(60) NOT NULL DEFAULT ''", "payer_email VARCHAR(190) NOT NULL DEFAULT ''",
          "payer_id VARCHAR(20) NOT NULL DEFAULT ''", "card_brand VARCHAR(20) NOT NULL DEFAULT ''", "card_last4 VARCHAR(4) NOT NULL DEFAULT ''",
          "discount DECIMAL(10,2) NOT NULL DEFAULT 0", "coupon VARCHAR(30) NOT NULL DEFAULT ''", "customer_note VARCHAR(255) NOT NULL DEFAULT ''",
          "carrier VARCHAR(30) NOT NULL DEFAULT ''", "tracking_no VARCHAR(40) NOT NULL DEFAULT ''", "paid_at DATETIME DEFAULT NULL",
          "shipped_at DATETIME DEFAULT NULL", "delivered_at DATETIME DEFAULT NULL", "invoice_no VARCHAR(30) NOT NULL DEFAULT ''"] as $c) {
    $db->query("ALTER TABLE lab_store_orders ADD COLUMN IF NOT EXISTS $c");
}

// ── Reference data ──────────────────────────────────────────────────────────
$COUNTRIES = ['CZ'=>'Czech Republic','SK'=>'Slovakia','DE'=>'Germany','AT'=>'Austria','PL'=>'Poland','FR'=>'France','NL'=>'Netherlands','GB'=>'United Kingdom','US'=>'United States'];
$VAT = ['CZ'=>21,'SK'=>20,'DE'=>19,'AT'=>20,'PL'=>23,'FR'=>20,'NL'=>21,'GB'=>20,'US'=>0];
$STATUS = [1=>'Awaiting payment',2=>'Processing',3=>'Packed',4=>'Shipped',5=>'Completed',6=>'Refunded'];
$GAMES = ['Ironfront 1985'=>'ironfront','Coldwater Ridge'=>'coldwater','Outpost Zero'=>'outpost','Bastion'=>'bastion'];
$CATS = ['apparel'=>'Apparel','outerwear'=>'Outerwear','headwear'=>'Headwear','accessories'=>'Accessories','prints'=>'Prints'];

function shipping_eur(string $country, float $subtotal, bool $express): float {
    $eu = !in_array($country, ['GB','US'], true);
    if ($country === 'CZ') $base = 3.90; elseif ($country === 'GB') $base = 9.90; elseif ($country === 'US') $base = 12.50; else $base = 7.40;
    if ($eu && $subtotal >= 60 && !$express) $base = 0.0;
    return $base + ($express ? 9.00 : 0.0);
}

// ── Seed (versioned so existing databases are rewritten once) ───────────────
$sv = $db->query("SELECT v FROM lab_store_meta WHERE k='seed_v'");
$sv = $sv ? ($sv->fetch_assoc()['v'] ?? 0) : 0;
if ((int)$sv !== SEED_V) {
    $products = [
        // id, slug, name, game, category, color, price, compare_at, image, sizes, stock, badge, sort, description, materials
        [1029401,'ironfront-insignia-tee','Insignia Tee','Ironfront 1985','apparel','Black',24.00,null,'1618354691373-d851c5c3a990','S,M,L,XL,XXL',140,'',1,
         'Heavyweight black tee with the 3rd Shock Army insignia embroidered on the left chest. Boxy fit, dropped shoulders. The one most of the studio wears on Fridays.','100% organic cotton, 220 gsm. Embroidered chest badge. Wash at 30 °C inside out, do not tumble dry.'],
        [1029402,'bastion-classic-tee-white','Classic Tee — White','Bastion','apparel','White',19.00,null,'1521572163474-6864f9cf17ab','S,M,L,XL',220,'',2,
         'A plain white tee with a small Bastion wordmark printed on the back neck. Regular fit.','100% combed cotton, 180 gsm. Water-based print. Wash at 40 °C.'],
        [1029403,'coldwater-heather-tee','Ridge Line Tee','Coldwater Ridge','apparel','Heather grey',22.00,null,'1622445275463-afa2ab738c34','XS,S,M,L,XL',9,'Low stock',3,
         'Heather grey tee with the Coldwater Ridge contour map printed across the back. Slightly tapered fit.','60% cotton, 40% polyester, 165 gsm. Wash at 30 °C.'],
        [1029404,'outpost-zero-hoodie','Heavyweight Hoodie','Outpost Zero','apparel','Ash grey',54.00,null,'1556821840-3a63f95609a7','S,M,L,XL,XXL',64,'',4,
         'Brushed-back fleece hoodie with a double-layer hood and the Outpost Zero station code tonal-printed on the sleeve.','80% cotton, 20% polyester, 400 gsm. Ribbed cuffs and hem. Wash at 30 °C.'],
        [1029405,'ironfront-m65-field-parka','M-65 Field Parka','Ironfront 1985','outerwear','Olive drab',149.00,179.00,'1544022613-e87ca75a784a','S,M,L,XL',23,'Limited',5,
         'Our take on the field parka from the Winter Campaign: four bellow pockets, concealed hood in the collar, removable quilted liner. Numbered run of 400.','Shell: 50% cotton, 50% nylon ripstop. Liner: 100% polyester quilt. Brass zip, snap storm flap. Dry clean recommended.'],
        [1029406,'coldwater-flight-jacket','Flight Jacket','Coldwater Ridge','outerwear','Rust',119.00,null,'1591047139829-d91aecb6caea','S,M,L,XL',31,'',6,
         'Lightweight bomber in a washed rust colour with the Coldwater Ridge ranger patch on the sleeve pocket.','100% nylon shell, polyester lining. Knit collar and cuffs. Hand wash cold.'],
        [1029407,'washed-field-cap','Washed Field Cap','Ironfront 1985','headwear','Charcoal',22.00,null,'1521369909029-2afed882baee','One size',88,'',7,
         'Unstructured six-panel cap, garment-washed for a broken-in feel. Small embroidered unit number on the side.','100% cotton twill. Brass buckle strap. Spot clean only.'],
        [1029408,'winter-campaign-beanie','Winter Campaign Beanie','Ironfront 1985','headwear','Red / grey',19.00,null,'1576871337632-b9aef4c17ab9','One size',120,'New',8,
         'Double-layer rib beanie with a woven Winter Campaign label. Fits over headphones, more or less.','100% merino wool. Hand wash cold, dry flat.'],
        [1029409,'bastion-enamel-mug','Studio Mug','Bastion','accessories','White',14.00,null,'1514228742587-6b1558fcca3d','350 ml',300,'',9,
         'The same stoneware mug that lives on every desk at the Prague studio. Dishwasher safe, coffee not included.','Glazed stoneware, 350 ml. Dishwasher and microwave safe.'],
        [1029410,'recon-24l-daypack','Recon 24L Daypack','Coldwater Ridge','accessories','Navy',69.00,null,'1553062407-98eeb64c6a62','24 L',4,'Low stock',10,
         'Roll-top daypack with a padded 16" laptop sleeve, side bottle pockets and a hidden passport pocket against your back.','600D recycled polyester with PU coating. YKK zips. Wipe clean.'],
        [1029411,'outpost-zero-desk-mat','Desk Mat XL','Outpost Zero','accessories','Black',29.00,35.00,'1615663245857-ac93bb7c39e7','900 × 400 mm',75,'',11,
         'Extra-large desk mat printed with the Outpost Zero station schematics. Stitched edges, rubber base.','Micro-weave cloth top, 4 mm natural rubber base. Hand wash cold.'],
        [1029412,'ironfront-campaign-prints','Campaign Art Prints (set of 3)','Ironfront 1985','prints','',39.00,null,'1513519245088-0e12902e5a38','A3',50,'',12,
         'Three A3 giclée prints of concept art from the Ironfront 1985 Winter Campaign, signed by the art director. Frames not included.','230 gsm matte fine-art paper, archival pigment inks. Shipped flat in a rigid mailer.'],
        [1030099,'bastion-welcome-tee','Welcome Tee','Bastion','apparel','White',19.00,null,'1620799140408-edc6dcb6d633','S,M,L,XL',0,'',99,
         'Sign-up gift tee.','100% cotton.'],
    ];
    $p = $db->prepare("INSERT INTO lab_store_products (id,slug,name,game,category,color,price,compare_at,image,sizes,stock,badge,listed,sort,description,materials)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE slug=VALUES(slug),name=VALUES(name),game=VALUES(game),category=VALUES(category),color=VALUES(color),
        price=VALUES(price),compare_at=VALUES(compare_at),image=VALUES(image),sizes=VALUES(sizes),stock=VALUES(stock),badge=VALUES(badge),listed=VALUES(listed),
        sort=VALUES(sort),description=VALUES(description),materials=VALUES(materials)");
    foreach ($products as $r) {
        $listed = $r[0] === 1030099 ? 0 : 1;
        $p->bind_param('isssssddssisiiss', $r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$r[8],$r[9],$r[10],$r[11],$listed,$r[12],$r[13],$r[14]);
        $p->execute();
    }
    $p->close();
    $pmap = [];
    foreach ($db->query("SELECT id,name,price FROM lab_store_products") as $row) $pmap[(int)$row['id']] = $row;

    $customers = [
        // email, password, name, phone, country, address, city, postcode
        ['j.vesely@example.cz','vesely-2026','Jan Veselý','+420 777 555 210','CZ','Křížová 12','Praha 5','150 00'],
        ['m.novak@example.cz','novak-2026','Marek Novák','+420 602 555 118','CZ','Nádražní 5','Ostrava','702 00'],
        ['l.turner@example.com','turner-2026','Laura Turner','+1 512 555 0176','US','88 Market St, Apt 4B','Austin, TX','78701'],
        ['sophie.martin@example.fr','martin-2026','Sophie Martin','+33 6 55 50 12 47','FR','14 rue des Lilas','Lyon','69003'],
        ['lukas.weber@example.de','weber-2026','Lukas Weber','+49 1525 5550193','DE','Lindenstraße 41','Leipzig','04109'],
        ['emily.clarke@example.co.uk','clarke-2026','Emily Clarke','+44 7700 900412','GB','27 Harrow Road','Bristol','BS2 8QL'],
        ['t.kowalski@example.pl','kowalski-2026','Tomasz Kowalski','+48 501 555 284','PL','ul. Długa 17/3','Gdańsk','80-827'],
        ['d.svoboda@example.cz','svoboda-2026','Daniel Svoboda','+420 731 555 902','CZ','Masarykova 220','Brno','602 00'],
    ];
    $iu = $db->prepare("INSERT IGNORE INTO lab_store_users (email,password,name) VALUES (?,?,?)");
    $uu = $db->prepare("UPDATE lab_store_users SET name=?,phone=?,country=?,address_line=?,city=?,postcode=?,newsletter=1 WHERE email=?");
    $uid = [];
    foreach ($customers as [$em,$pw,$nm,$ph,$co,$ad,$ci,$pc]) {
        $h = password_hash($pw, PASSWORD_BCRYPT);
        $iu->bind_param('sss',$em,$h,$nm); $iu->execute();
        $uu->bind_param('sssssss',$nm,$ph,$co,$ad,$ci,$pc,$em); $uu->execute();
        $uid[$em] = (int)$db->query("SELECT id FROM lab_store_users WHERE email='" . $db->real_escape_string($em) . "'")->fetch_assoc()['id'];
    }
    $iu->close(); $uu->close();
    $cust = []; foreach ($customers as $c) $cust[$c[0]] = $c;

    $rates = ['EUR'=>[1,'€'],'CZK'=>[25.2,'Kč'],'USD'=>[1.08,'$'],'GBP'=>[0.85,'£'],'PLN'=>[4.3,'zł']];
    $orders = [
        // id, email, cur, status, pay(1 PayPal,2 card,3 bank), card, ip, ua, items[[pid,size,qty]], express, coupon/discount%, carrier, tracking, created, customer note, internal note
        [1003781,'sophie.martin@example.fr','EUR',5,2,['Visa','4417'],'88.162.14.203','Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/605.1.15 Safari/17.5',[[1029404,'M',1],[1029409,'',1]],false,null,'DPD','15501987412366','2026-10-04 19:12:08','',''],
        [1003782,'lukas.weber@example.de','EUR',5,1,null,'91.64.201.17','Mozilla/5.0 (Windows NT 10.0; Win64; x64) Gecko/20100101 Firefox/131.0',[[1029405,'L',1]],true,null,'DHL Express','JJD000390012745519','2026-10-11 08:44:51','Bitte beim Nachbarn (Nr. 43) abgeben, falls ich nicht da bin.',''],
        [1003783,'j.vesely@example.cz','CZK',5,1,null,'94.218.66.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36',[[1029401,'L',1],[1029407,'',1]],false,null,'Zásilkovna','Z 2207 4419 381','2026-10-15 21:03:37','',''],
        [1003784,'emily.clarke@example.co.uk','GBP',4,2,['Mastercard','0051'],'86.140.77.212','Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',[[1029406,'M',1],[1029408,'',1]],false,['WINTER10',10],'Royal Mail','RM 4410 2283 9GB','2026-11-18 12:27:19','Gift — please leave the price off the packing slip.',''],
        [1003785,'t.kowalski@example.pl','PLN',5,1,null,'83.24.190.66','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/129.0 Safari/537.36',[[1029411,'',1],[1029401,'XL',1]],false,null,'InPost','6203 1144 9872 0013 3341 55','2026-10-22 16:50:02','',''],
        [1003786,'d.svoboda@example.cz','CZK',6,2,['Visa','9921'],'185.47.220.9','Mozilla/5.0 (Android 15; Mobile) Gecko/131.0 Firefox/131.0',[[1029410,'',1]],false,null,'PPL','40719983215','2026-10-28 10:31:44','','Refund issued 06 Nov — strap torn on arrival, carrier claim PPL-CL-88213 open.'],
        [1003787,'l.turner@example.com','USD',5,1,null,'72.177.44.130','Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/537.36 Chrome/130.0 Safari/537.36',[[1029412,'',1],[1029409,'',2]],false,null,'USPS','9400 1112 0298 7734 1150 62','2026-11-02 02:14:55','',''],
        [1003788,'m.novak@example.cz','CZK',4,3,null,'46.167.210.42','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Edg/130.0 Safari/537.36',[[1029404,'XL',1]],false,null,'PPL','40720011874','2026-11-20 18:09:12','','Bank transfer matched on 21 Nov (VS 1003788).'],
        [1003789,'sophie.martin@example.fr','EUR',2,1,null,'88.162.14.203','Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/605.1.15 Safari/17.5',[[1029408,'',2]],false,null,'','','2026-11-29 22:41:30','C\'est un cadeau pour Paul — joyeux Noël !',''],
        [1003790,'j.vesely@example.cz','EUR',5,1,null,'94.218.66.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36',[[1029405,'M',1],[1029401,'L',1]],true,null,'DHL Express','JJD000390013022871','2026-11-24 07:55:13','Please invoice my company: Veselý Systems s.r.o., IČO 08451271, DIČ CZ08451271.','Customer called 25 Nov to change delivery to office address (Rohanské nábřeží 678/23, Praha 8). Verified via DOB 14/03/1986. Do not ship to home address.'],
        [1003791,'m.novak@example.cz','CZK',5,1,null,'46.167.210.42','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Edg/130.0 Safari/537.36',[[1029404,'XL',1]],false,null,'PPL','40718822041','2026-10-09 13:20:47','',''],
        [1003792,'l.turner@example.com','USD',2,1,null,'72.177.44.130','Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',[[1029407,'',1],[1029412,'',1]],false,null,'','','2026-12-01 23:48:06','',''],
    ];
    $up = $db->prepare("INSERT INTO lab_store_orders (id,user_id,payment_method_id,transaction_id,order_status_id,currency_code,currency_symbol,ip_address,bill_email,bill_name,bill_address,
        subtotal,tax,shipping_price,total,note,items_json,created_at,user_agent,ship_name,ship_line1,ship_city,ship_postcode,ship_country,ship_phone,ship_method,payer_email,payer_id,
        card_brand,card_last4,discount,coupon,customer_note,carrier,tracking_no,paid_at,shipped_at,delivered_at,invoice_no)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),payment_method_id=VALUES(payment_method_id),transaction_id=VALUES(transaction_id),order_status_id=VALUES(order_status_id),
        currency_code=VALUES(currency_code),currency_symbol=VALUES(currency_symbol),ip_address=VALUES(ip_address),bill_email=VALUES(bill_email),bill_name=VALUES(bill_name),
        bill_address=VALUES(bill_address),subtotal=VALUES(subtotal),tax=VALUES(tax),shipping_price=VALUES(shipping_price),total=VALUES(total),note=VALUES(note),
        items_json=VALUES(items_json),created_at=VALUES(created_at),user_agent=VALUES(user_agent),ship_name=VALUES(ship_name),ship_line1=VALUES(ship_line1),
        ship_city=VALUES(ship_city),ship_postcode=VALUES(ship_postcode),ship_country=VALUES(ship_country),ship_phone=VALUES(ship_phone),ship_method=VALUES(ship_method),
        payer_email=VALUES(payer_email),payer_id=VALUES(payer_id),card_brand=VALUES(card_brand),card_last4=VALUES(card_last4),discount=VALUES(discount),coupon=VALUES(coupon),
        customer_note=VALUES(customer_note),carrier=VALUES(carrier),tracking_no=VALUES(tracking_no),paid_at=VALUES(paid_at),shipped_at=VALUES(shipped_at),
        delivered_at=VALUES(delivered_at),invoice_no=VALUES(invoice_no)");
    mt_srand(1003780);
    foreach ($orders as [$oid,$em,$cur,$status,$pay,$card,$ip,$ua,$lines,$express,$coupon,$carrier,$track,$created,$cnote,$inote]) {
        $c = $cust[$em]; [$rate,$sym] = $rates[$cur];
        $items = []; $subEur = 0.0;
        foreach ($lines as [$pid,$size,$qty]) {
            $pr = $pmap[$pid]; $subEur += $pr['price'] * $qty;
            $items[] = ['id'=>$pid,'name'=>$pr['name'],'sku'=>'STORE-' . $pid,'quantity'=>$qty,'price'=>'0.00',
                        'final_price'=>number_format($pr['price'] * $rate * $qty, 2, '.', ''),'options'=>json_encode($size !== '' ? ['Size'=>$size] : new stdClass)];
        }
        $discEur = $coupon ? round($subEur * $coupon[1] / 100, 2) : 0.0;
        $shipEur = shipping_eur($c[4], $subEur - $discEur, $express);
        $sub = round($subEur * $rate, 2); $disc = round($discEur * $rate, 2); $ship = round($shipEur * $rate, 2);
        if ($c[4] === 'US') { $tax = round(($sub - $disc) * 0.0825, 2); $total = $sub - $disc + $ship + $tax; }
        else { $v = $GLOBALS['VAT'][$c[4]]; $tax = round(($sub - $disc + $ship) * $v / (100 + $v), 2); $total = $sub - $disc + $ship; }
        $payerId = $pay === 1 ? strtoupper(substr(bin2hex(random_bytes(7)), 0, 13)) : '';
        $txn = $pay === 1 ? strtoupper(substr(bin2hex(random_bytes(9)), 0, 17)) : ($pay === 2 ? 'ch_3Q' . substr(bin2hex(random_bytes(10)), 0, 18) : 'VS' . $oid);
        $note = $pay === 1 ? 'paypal sale-completed received' : ($pay === 2 ? 'card payment captured (3-D Secure passed)' : 'SEPA bank transfer received');
        if ($status === 2 && $pay === 1) $note = 'paypal sale-completed received';
        if ($inote !== '') $note .= ' | staff: ' . $inote;
        $paid = date('Y-m-d H:i:s', strtotime($created) + 90);
        $shipped = $status >= 4 ? date('Y-m-d H:i:s', strtotime($created) + 86400 + 3600 * 7) : null;
        $delivered = ($status === 5 || $status === 6) ? date('Y-m-d H:i:s', strtotime($created) + 86400 * ($c[4] === 'CZ' ? 2 : 4) + 3600 * 5) : null;
        $method = ($express ? 'Express (' : 'Standard (') . ($carrier ?: ($c[4] === 'US' ? 'USPS' : 'DPD')) . ')';
        $addr = $c[5] . ', ' . $c[7] . ' ' . $c[6] . ', ' . $c[4];
        $payerEmail = $pay === 1 ? $em : '';
        $brand = $card[0] ?? ''; $last4 = $card[1] ?? '';
        $cp = $coupon[0] ?? ''; $inv = 'BI-2026-' . str_pad((string)($oid - 1003000), 5, '0', STR_PAD_LEFT);
        $itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE);
        $uidv = $uid[$em];
        $up->bind_param('iiisissssss' . 'dddd' . str_repeat('s', 15) . 'd' . str_repeat('s', 8),
            $oid,$uidv,$pay,$txn,$status,$cur,$sym,$ip,$em,$c[2],$addr,$sub,$tax,$ship,$total,$note,$itemsJson,$created,$ua,$c[2],$c[5],$c[6],$c[7],$c[4],$c[3],$method,
            $payerEmail,$payerId,$brand,$last4,$disc,$cp,$cnote,$carrier,$track,$paid,$shipped,$delivered,$inv);
        $up->execute();
    }
    $up->close();
    $db->query("ALTER TABLE lab_store_orders AUTO_INCREMENT=1003793");
    // Older databases kept a flag in the payment note of #1003790.
    $db->query("UPDATE lab_store_orders SET note=REGEXP_REPLACE(note, ' ?\\\\|? ?internal-ref:flag\\\\{[^}]*\\\\}', '') WHERE note LIKE '%flag{%'");
    $db->query("INSERT INTO lab_store_meta (k,v) VALUES ('seed_v','" . SEED_V . "') ON DUPLICATE KEY UPDATE v=VALUES(v)");
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function img($id, $w, $h = null){ return 'https://images.unsplash.com/photo-' . $id . '?auto=format&fit=crop&q=72&w=' . $w . ($h ? '&h=' . $h : ''); }
function money($v, $cur = 'EUR'){
    $sym = ['EUR'=>'€','CZK'=>'Kč','USD'=>'$','GBP'=>'£','PLN'=>'zł'][$cur] ?? $cur;
    $n = number_format((float)$v, 2, '.', ' ');
    return in_array($cur, ['CZK','PLN'], true) ? "$n $sym" : "$sym$n";
}
function cur_user($db){
    if (empty($_SESSION['store_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_store_users WHERE id=?");
    $st->bind_param('i',$_SESSION['store_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function products($db, string $where = '1', array $params = [], string $order = 'sort'){
    $sql = "SELECT * FROM lab_store_products WHERE listed=1 AND $where ORDER BY $order";
    $st = $db->prepare($sql);
    if ($params) $st->bind_param(str_repeat('s', count($params)), ...$params);
    $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();
    return $rows;
}
function product_by($db, string $col, $val){
    $st = $db->prepare("SELECT * FROM lab_store_products WHERE $col=?");
    $t = is_int($val) ? 'i' : 's'; $st->bind_param($t, $val); $st->execute();
    $r = $st->get_result()->fetch_assoc(); $st->close(); return $r;
}
function cart_lines($db){
    $lines = []; $sub = 0.0;
    foreach ($_SESSION['cart'] ?? [] as $key => $c) {
        $p = product_by($db, 'id', (int)$c['pid']); if (!$p) continue;
        $lines[] = ['key'=>$key,'p'=>$p,'size'=>$c['size'],'qty'=>(int)$c['qty'],'line'=>$p['price'] * $c['qty']];
        $sub += $p['price'] * $c['qty'];
    }
    return [$lines, $sub];
}
function cart_count(){ $n = 0; foreach ($_SESSION['cart'] ?? [] as $c) $n += (int)$c['qty']; return $n; }

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';
$me = cur_user($db);

if ($action === 'logout') { session_destroy(); header('Location: /'); exit; }

// ── Order JSON endpoint (the vulnerable surface) ────────────────────────────
if ($view === 'order_api') {
    header('Content-Type: application/json');
    if (!$me) { http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
    $id = (int)($_GET['id'] ?? 0);
    // VULNERABLE: fetches the order by id only, with no check that it belongs to
    // the signed-in customer. ?confirmed=true is cosmetic, as in the report.
    $st = $db->prepare("SELECT * FROM lab_store_orders WHERE id=?");
    $st->bind_param('i',$id); $st->execute();
    $ord = $st->get_result()->fetch_assoc(); $st->close();
    if (!$ord) { http_response_code(404); echo json_encode(['error'=>'Order not found']); exit; }
    $items = json_decode($ord['items_json'] ?: '[]', true) ?: [];
    foreach ($items as &$it) {
        $it['order_id'] = (int)$ord['id']; $it['user_id'] = (int)$ord['user_id'];
        $p = product_by($db, 'id', (int)$it['id']);
        $it['image'] = $p ? img($p['image'], 160, 160) : null;
        $it['url'] = $p && $p['listed'] ? '/products/' . $p['slug'] : null;
        $it['color'] = $p['color'] ?? '';
    }
    unset($it);
    $methods = [1=>'PayPal', 2=>'Card', 3=>'Bank transfer'];
    $trackUrl = ['DHL Express'=>'https://www.dhl.com/track?id=','DPD'=>'https://tracking.dpd.de/parcel/','PPL'=>'https://www.ppl.cz/vyhledat-zasilku?shipmentId=',
                 'USPS'=>'https://tools.usps.com/go/TrackConfirmAction?tLabels=','Royal Mail'=>'https://www.royalmail.com/track-your-item#/tracking-results/',
                 'InPost'=>'https://inpost.pl/sledzenie-przesylek?number=','Zásilkovna'=>'https://tracking.packeta.com/cs/?id='];
    echo json_encode([
        'id'=>(string)$ord['id'],
        'payment_method_id'=>(string)$ord['payment_method_id'],
        'payment_method'=>$methods[(int)$ord['payment_method_id']] ?? 'PayPal',
        'transaction_id'=>$ord['transaction_id'],
        'hash'=>null,
        'price_subtotal'=>number_format($ord['subtotal'],2,'.',''),
        'tax'=>number_format($ord['tax'],2,'.',''),
        'shipping_price'=>number_format($ord['shipping_price'],2,'.',''),
        'discount'=>(float)$ord['discount'] > 0 ? number_format($ord['discount'],2,'.','') : null,
        'ip_address'=>$ord['ip_address'],
        'user_agent'=>$ord['user_agent'] ?: null,
        'user_id'=>(string)$ord['user_id'],
        'order_status_id'=>(string)$ord['order_status_id'],
        'order_status'=>$STATUS[(int)$ord['order_status_id']] ?? 'Processing',
        'price_total'=>number_format($ord['total'],2,'.',''),
        'created_at'=>$ord['created_at'],
        'paid_at'=>$ord['paid_at'],
        'shipped_at'=>$ord['shipped_at'],
        'delivered_at'=>$ord['delivered_at'],
        'note'=>$ord['note'],
        'customer_note'=>$ord['customer_note'] ?: null,
        'invoice_number'=>$ord['invoice_no'] ?: null,
        'confirmed'=>($_GET['confirmed'] ?? '') === 'true',
        'billing'=>['name'=>$ord['bill_name'],'email'=>$ord['bill_email'],'address'=>$ord['bill_address'],'phone'=>$ord['ship_phone'] ?: null],
        'shipping'=>['name'=>$ord['ship_name'] ?: $ord['bill_name'],'line1'=>$ord['ship_line1'],'city'=>$ord['ship_city'],'postcode'=>$ord['ship_postcode'],
                     'country'=>$ord['ship_country'],'country_name'=>$COUNTRIES[$ord['ship_country']] ?? null,'phone'=>$ord['ship_phone'],'method'=>$ord['ship_method'] ?: null],
        'payer'=>$ord['payer_email'] ? ['email'=>$ord['payer_email'],'payer_id'=>$ord['payer_id']] : null,
        'card'=>$ord['card_last4'] ? ['brand'=>$ord['card_brand'],'last4'=>$ord['card_last4']] : null,
        'tracking'=>$ord['tracking_no'] ? ['carrier'=>$ord['carrier'],'number'=>$ord['tracking_no'],'url'=>($trackUrl[$ord['carrier']] ?? '#') . rawurlencode(str_replace(' ','',$ord['tracking_no']))] : null,
        'currency'=>['code'=>$ord['currency_code'],'symbol'=>$ord['currency_symbol']],
        'order_items'=>$items,
        'coupon'=>$ord['coupon'] ?: null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ── Cart ────────────────────────────────────────────────────────────────────
if ($action === 'cart_add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = product_by($db, 'id', (int)($_POST['pid'] ?? 0));
    if ($p && $p['listed']) {
        $sizes = explode(',', $p['sizes']); $size = $_POST['size'] ?? $sizes[0];
        if (!in_array($size, $sizes, true)) $size = $sizes[0];
        $qty = max(1, min(10, (int)($_POST['qty'] ?? 1)));
        $key = $p['id'] . '|' . $size;
        $_SESSION['cart'][$key] = ['pid'=>(int)$p['id'], 'size'=>$size, 'qty'=>min(10, ($_SESSION['cart'][$key]['qty'] ?? 0) + $qty)];
    }
    header('Location: /cart?added=1'); exit;
}
if ($action === 'cart_update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = $_POST['key'] ?? ''; $qty = (int)($_POST['qty'] ?? 0);
    if (isset($_SESSION['cart'][$key])) { if ($qty <= 0) unset($_SESSION['cart'][$key]); else $_SESSION['cart'][$key]['qty'] = min(10, $qty); }
    header('Location: /cart'); exit;
}

// ── Register / Login ────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??'');
    $country = isset($COUNTRIES[$_POST['country'] ?? '']) ? $_POST['country'] : 'CZ'; $nl = isset($_POST['newsletter']) ? 1 : 0;
    if ($email===''||strlen($pass)<6||$name==='') { $error='Enter your name, email, and a 6+ character password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_store_users WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_store_users (email,password,name,country,newsletter) VALUES (?,?,?,?,?)");
            $st->bind_param('ssssi',$email,$h,$name,$country,$nl); $st->execute();
            $_SESSION['store_uid']=$db->insert_id; $st->close();
            $to = $_SESSION['after_login'] ?? '/account'; unset($_SESSION['after_login']);
            header('Location: ' . $to); exit;
        }
    }
}
if ($action==='login' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_store_users WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) {
        $_SESSION['store_uid']=$u['id'];
        $to = $_SESSION['after_login'] ?? '/account'; unset($_SESSION['after_login']);
        header('Location: ' . $to); exit;
    }
    $error='Invalid email or password.';
}
if (in_array($view, ['account','confirm','checkout','details'], true) && !$me) {
    $_SESSION['after_login'] = $view === 'checkout' ? '/checkout' : ($view === 'confirm' ? '/account/orders/' . (int)($_GET['id'] ?? 0) : '/account');
    header('Location: /login'); exit;
}
if ($me && in_array($action, ['login','register'], true)) { header('Location: /account'); exit; }

// ── Account details ─────────────────────────────────────────────────────────
if ($me && $view === 'details' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = fn($k) => trim(mb_substr((string)($_POST[$k] ?? ''), 0, 160));
    $country = isset($COUNTRIES[$_POST['country'] ?? '']) ? $_POST['country'] : $me['country'];
    $nl = isset($_POST['newsletter']) ? 1 : 0;
    $name = $f('name') ?: $me['name']; $phone = $f('phone'); $line = $f('address_line'); $city = $f('city'); $pc = $f('postcode');
    $st = $db->prepare("UPDATE lab_store_users SET name=?,phone=?,country=?,address_line=?,city=?,postcode=?,newsletter=? WHERE id=?");
    $st->bind_param('ssssssii',$name,$phone,$country,$line,$city,$pc,$nl,$me['id']); $st->execute(); $st->close();
    header('Location: /account/details?saved=1'); exit;
}

// ── Checkout ────────────────────────────────────────────────────────────────
if ($me && $view === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    [$lines, $sub] = cart_lines($db);
    $f = fn($k) => trim(mb_substr((string)($_POST[$k] ?? ''), 0, 160));
    $country = isset($COUNTRIES[$_POST['country'] ?? '']) ? $_POST['country'] : 'CZ';
    $name = $f('ship_name'); $line = $f('line1'); $city = $f('city'); $pc = $f('postcode'); $phone = $f('phone');
    $express = ($_POST['delivery'] ?? '') === 'express'; $pay = ($_POST['payment'] ?? '') === 'bank' ? 3 : 1;
    if (!$lines) { $error = 'Your basket is empty.'; }
    elseif ($name === '' || $line === '' || $city === '' || $pc === '' || $phone === '') { $error = 'Please fill in your full delivery address and phone number.'; }
    else {
        $items = [];
        foreach ($lines as $l) $items[] = ['id'=>(int)$l['p']['id'],'name'=>$l['p']['name'],'sku'=>'STORE-' . $l['p']['id'],'quantity'=>$l['qty'],'price'=>'0.00',
            'final_price'=>number_format($l['line'], 2, '.', ''),'options'=>json_encode($l['size'] !== '' && !preg_match('/ml|mm|L$|A3/', $l['size']) && $l['size'] !== 'One size' ? ['Size'=>$l['size']] : new stdClass)];
        $ship = shipping_eur($country, $sub, $express);
        if ($country === 'US') { $tax = 0.0; $total = $sub + $ship; }
        else { $v = $VAT[$country]; $tax = round(($sub + $ship) * $v / (100 + $v), 2); $total = $sub + $ship; }
        $status = $pay === 1 ? 2 : 1;
        $txn = $pay === 1 ? strtoupper(substr(bin2hex(random_bytes(9)), 0, 17)) : '';
        $payerId = $pay === 1 ? strtoupper(substr(bin2hex(random_bytes(7)), 0, 13)) : '';
        $payerEmail = $pay === 1 ? $me['email'] : '';
        $note = $pay === 1 ? 'paypal sale-completed received' : 'awaiting SEPA bank transfer';
        $paid = $pay === 1 ? date('Y-m-d H:i:s') : null;
        $ip = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
        $method = $express ? 'Express (DHL Express)' : 'Standard (' . ($country === 'US' ? 'USPS' : ($country === 'CZ' ? 'PPL' : 'DPD')) . ')';
        $addr = "$line, $pc $city, $country"; $cnote = $f('customer_note');
        $itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE);
        $st = $db->prepare("INSERT INTO lab_store_orders (user_id,payment_method_id,transaction_id,order_status_id,currency_code,currency_symbol,ip_address,bill_email,bill_name,bill_address,
            subtotal,tax,shipping_price,total,note,items_json,user_agent,ship_name,ship_line1,ship_city,ship_postcode,ship_country,ship_phone,ship_method,payer_email,payer_id,customer_note,paid_at)
            VALUES (?,?,?,?,'EUR','€'," . implode(',', array_fill(0, 22, '?')) . ")");
        $st->bind_param('iisissss' . 'dddd' . str_repeat('s', 14), $me['id'],$pay,$txn,$status,$ip,$me['email'],$name,$addr,$sub,$tax,$ship,$total,$note,$itemsJson,$ua,
            $name,$line,$city,$pc,$country,$phone,$method,$payerEmail,$payerId,$cnote,$paid);
        $st->execute(); $oid = $db->insert_id; $st->close();
        if ($pay === 3) { $db->query("UPDATE lab_store_orders SET transaction_id='VS$oid' WHERE id=$oid"); }
        $db->query("UPDATE lab_store_orders SET invoice_no=CONCAT('BI-2026-', LPAD(id-1003000,5,'0')) WHERE id=$oid");
        // remember the address for next time
        $su = $db->prepare("UPDATE lab_store_users SET phone=?,country=?,address_line=?,city=?,postcode=? WHERE id=?");
        $su->bind_param('sssssi',$phone,$country,$line,$city,$pc,$me['id']); $su->execute(); $su->close();
        $_SESSION['cart'] = [];
        header('Location: /account/orders/' . $oid . '?placed=1'); exit;
    }
}

// ── Page data ───────────────────────────────────────────────────────────────
$myOrders = [];
if ($me && $view === 'account') {
    $st = $db->prepare("SELECT * FROM lab_store_orders WHERE user_id=? ORDER BY id DESC");
    $st->bind_param('i',$me['id']); $st->execute();
    $myOrders = $st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();
}
$confirmId = ($me && $view==='confirm') ? (int)($_GET['id'] ?? 0) : 0;
$product = null;
if ($view === 'product') { $product = product_by($db, 'slug', (string)($_GET['slug'] ?? '')); if (!$product || !$product['listed']) { http_response_code(404); $view = 'notfound'; } }
if ($view === '' && $action === '') $view = 'home';
if ($action === 'login' || $action === 'register') $view = 'auth';

$titles = ['home'=>'Official merchandise','shop'=>'Shop all','product'=>$product['name'] ?? '','cart'=>'Basket','checkout'=>'Checkout','account'=>'My orders',
           'details'=>'Account details','confirm'=>'Order #' . $confirmId,'auth'=>$action === 'register' ? 'Create account' : 'Sign in','notfound'=>'Not found'];
$pageTitle = ($titles[$view] ?? 'Store') . ' · Bastion Store';
$cartN = cart_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oswald:wght@500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
:root{--bg:#111315;--s1:#171A1D;--s2:#1D2125;--line:#2A2E33;--line2:#353A40;--tx:#ECE9E3;--mu:#9C9A95;--mu2:#6E6C68;--acc:#E0A000;--acc2:#F2B829;--ok:#7FC98A;--warn:#E7B45A;--bad:#E98B7F;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',system-ui,sans-serif;background:var(--bg);color:var(--tx);line-height:1.5;font-size:15px;-webkit-font-smoothing:antialiased;}
a{color:inherit;text-decoration:none;}
img{display:block;max-width:100%;}
.mono{font-family:'JetBrains Mono',ui-monospace,monospace;}
.cond{font-family:'Oswald',sans-serif;text-transform:uppercase;letter-spacing:.02em;}
.container{max-width:1240px;margin:0 auto;padding:0 24px;}

.util{background:#0B0C0E;border-bottom:1px solid #1E2124;font-size:12px;color:var(--mu);}
.util .container{display:flex;gap:22px;height:34px;align-items:center;}
.util .sp{flex:1;}
.util b{color:var(--tx);font-weight:600;}
header.top{background:var(--bg);border-bottom:1px solid var(--line);position:sticky;top:0;z-index:20;}
header.top .container{display:flex;align-items:center;height:64px;gap:30px;}
.logo{font-family:'Oswald',sans-serif;font-weight:700;font-size:22px;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap;}
.logo b{color:var(--acc);font-weight:700;}
.mainnav{display:flex;gap:22px;font-size:14px;font-weight:500;color:#CFCBC4;}
.mainnav a:hover,.mainnav a.on{color:var(--tx);box-shadow:inset 0 -2px 0 var(--acc);}
.mainnav a{padding:21px 0;}
.mainnav a.sale{color:var(--bad);}
.hd-r{margin-left:auto;display:flex;align-items:center;gap:18px;font-size:14px;}
.search{display:flex;align-items:center;border:1px solid var(--line2);background:var(--s1);height:36px;width:220px;padding:0 10px;}
.search input{background:none;border:0;color:var(--tx);font:inherit;font-size:13px;width:100%;outline:none;}
.search svg{flex-shrink:0;opacity:.6;}
.hd-r a.lk{color:#CFCBC4;}.hd-r a.lk:hover{color:var(--tx);}
.cartlk{display:flex;align-items:center;gap:8px;}
.cartlk .n{background:var(--acc);color:#111;font-weight:700;font-size:11px;min-width:20px;height:20px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;padding:0 6px;}
@media(max-width:980px){.mainnav,.search{display:none;}}

.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 22px;font-weight:600;font-size:14px;border:1px solid transparent;cursor:pointer;font-family:inherit;}
.btn-acc{background:var(--acc);color:#111;}.btn-acc:hover{background:var(--acc2);}
.btn-ghost{border-color:#5a5853;color:var(--tx);background:transparent;}.btn-ghost:hover{border-color:var(--tx);}
.btn-wide{width:100%;}
.btn-sm{height:34px;padding:0 14px;font-size:13px;}

.hero{position:relative;height:520px;overflow:hidden;border-bottom:1px solid var(--line);}
.hero img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center 60%;}
.hero:after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,rgba(10,11,13,.88) 0%,rgba(10,11,13,.55) 45%,rgba(10,11,13,.05) 80%);}
.hero .container{position:relative;z-index:1;height:100%;display:flex;flex-direction:column;justify-content:center;}
.hero .kick{font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--acc);letter-spacing:.08em;}
.hero h1{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:58px;line-height:1.02;font-weight:600;max-width:620px;margin:14px 0 16px;}
.hero p{max-width:470px;color:#D4D0C9;font-size:16px;}
.hero .ctas{display:flex;gap:12px;margin-top:26px;}
.hero .meta{margin-top:34px;font-size:12px;color:var(--mu);display:flex;gap:26px;}
.hero .meta b{display:block;color:var(--tx);font-size:20px;font-family:'Oswald',sans-serif;font-weight:500;}
@media(max-width:700px){.hero{height:460px}.hero h1{font-size:38px}}

.sec{padding:56px 0 8px;}
.sec-h{display:flex;align-items:baseline;justify-content:space-between;margin-bottom:22px;gap:16px;}
.sec-h h2{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:26px;font-weight:600;letter-spacing:.01em;}
.sec-h a{font-size:13px;color:var(--mu);border-bottom:1px solid var(--line2);}
.sec-h a:hover{color:var(--tx);}

.games{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.game{position:relative;height:250px;overflow:hidden;border:1px solid var(--line);}
.game img{width:100%;height:100%;object-fit:cover;transition:transform .5s;}
.game:hover img{transform:scale(1.03);}
.game:after{content:'';position:absolute;inset:0;background:linear-gradient(0deg,rgba(8,9,10,.9),rgba(8,9,10,.05) 65%);}
.game .gt{position:absolute;left:20px;bottom:18px;z-index:1;}
.game .gt b{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:24px;font-weight:600;display:block;}
.game .gt span{font-size:13px;color:#C9C5BE;}
@media(max-width:820px){.games{grid-template-columns:1fr;}}

.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:28px 18px;}
@media(max-width:1000px){.grid{grid-template-columns:repeat(3,1fr);}}
@media(max-width:700px){.grid{grid-template-columns:repeat(2,1fr);}}
.pc .im{position:relative;aspect-ratio:4/5;background:var(--s2);overflow:hidden;}
.pc .im img{width:100%;height:100%;object-fit:cover;transition:transform .4s;}
.pc:hover .im img{transform:scale(1.03);}
.tag{position:absolute;top:10px;left:10px;font-size:11px;font-weight:700;padding:3px 8px;background:var(--tx);color:#111;letter-spacing:.02em;}
.tag.low{background:var(--warn);}
.tag.sale{background:var(--bad);color:#1a0b08;}
.pc .gm{font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--mu);margin-top:12px;letter-spacing:.04em;text-transform:uppercase;}
.pc .nm{font-weight:600;font-size:15px;margin-top:3px;}
.pc .pr{font-size:14px;margin-top:4px;color:#D9D5CE;}
.pc .pr s{color:var(--mu2);margin-left:6px;}
.pc .cl{font-size:12px;color:var(--mu);}

.svc{display:grid;grid-template-columns:repeat(3,1fr);border:1px solid var(--line);margin-top:56px;}
.svc div{padding:22px 24px;border-right:1px solid var(--line);}
.svc div:last-child{border-right:0;}
.svc b{display:block;font-size:14px;margin-bottom:4px;}
.svc span{font-size:13px;color:var(--mu);}
@media(max-width:760px){.svc{grid-template-columns:1fr;}.svc div{border-right:0;border-bottom:1px solid var(--line);}}

.story{display:grid;grid-template-columns:1.1fr 1fr;gap:0;border:1px solid var(--line);margin-top:56px;background:var(--s1);}
.story img{width:100%;height:100%;min-height:340px;object-fit:cover;}
.story .tx{padding:44px;}
.story h3{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:30px;font-weight:600;line-height:1.1;margin:10px 0 14px;}
.story p{color:#C9C5BE;font-size:15px;margin-bottom:12px;}
@media(max-width:820px){.story{grid-template-columns:1fr;}.story .tx{padding:26px;}}

footer.ft{border-top:1px solid var(--line);margin-top:72px;background:#0D0E10;}
.ft .cols{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:28px;padding:44px 0 30px;}
.ft h4{font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:var(--mu);margin-bottom:12px;font-weight:600;}
.ft li{list-style:none;font-size:14px;color:#CFCBC4;margin-bottom:8px;}
.ft li a:hover{color:var(--tx);}
.ft .about{font-size:13px;color:var(--mu);max-width:320px;margin-top:10px;}
.ft .nl{display:flex;margin-top:16px;max-width:320px;}
.ft .nl input{flex:1;background:var(--s1);border:1px solid var(--line2);border-right:0;color:var(--tx);padding:0 12px;height:40px;font:inherit;font-size:13px;}
.ft .legal{border-top:1px solid #1E2124;padding:18px 0;font-size:12px;color:var(--mu2);display:flex;flex-wrap:wrap;gap:8px 20px;justify-content:space-between;}
.pay{display:flex;gap:6px;}
.pay span{border:1px solid var(--line2);padding:2px 7px;font-size:11px;color:var(--mu);font-weight:600;}
@media(max-width:820px){.ft .cols{grid-template-columns:1fr 1fr;}}

.crumbs{font-size:13px;color:var(--mu);padding:22px 0 0;}
.crumbs a:hover{color:var(--tx);}
.crumbs span{margin:0 7px;color:var(--mu2);}

/* shop */
.shop{display:grid;grid-template-columns:220px 1fr;gap:36px;margin-top:22px;}
.filters h4{font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:var(--mu);margin:0 0 10px;font-weight:600;}
.filters ul{list-style:none;margin-bottom:26px;}
.filters li a{display:flex;justify-content:space-between;font-size:14px;padding:5px 0;color:#CFCBC4;}
.filters li a.on{color:var(--acc);font-weight:600;}
.filters li a span{color:var(--mu2);font-size:12px;}
.shop-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;font-size:13px;color:var(--mu);}
select.sel{background:var(--s1);color:var(--tx);border:1px solid var(--line2);height:34px;padding:0 10px;font:inherit;font-size:13px;}
@media(max-width:820px){.shop{grid-template-columns:1fr;}}

/* product */
.pdp{display:grid;grid-template-columns:1.15fr 1fr;gap:48px;margin-top:22px;}
.pdp .main{aspect-ratio:4/5;background:var(--s2);overflow:hidden;}
.pdp .main img{width:100%;height:100%;object-fit:cover;}
.thumbs{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:10px;}
.thumbs div{aspect-ratio:1;overflow:hidden;background:var(--s2);border:1px solid var(--line);}
.thumbs div.on{border-color:var(--acc);}
.thumbs img{width:100%;height:100%;object-fit:cover;}
.pdp h1{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:40px;font-weight:600;line-height:1.05;margin:6px 0 10px;}
.pdp .price{font-size:22px;font-weight:600;}
.pdp .price s{color:var(--mu2);font-size:17px;margin-left:8px;font-weight:400;}
.pdp .vat{font-size:12px;color:var(--mu);margin-top:2px;}
.opt-l{font-size:13px;font-weight:600;margin:26px 0 10px;display:flex;justify-content:space-between;}
.opt-l a{font-weight:400;color:var(--mu);border-bottom:1px solid var(--line2);}
.sizes{display:flex;flex-wrap:wrap;gap:8px;}
.sizes label{position:relative;}
.sizes input{position:absolute;opacity:0;}
.sizes span{display:inline-flex;min-width:54px;height:44px;align-items:center;justify-content:center;border:1px solid var(--line2);font-size:14px;cursor:pointer;padding:0 12px;}
.sizes input:checked+span{border-color:var(--tx);background:var(--tx);color:#111;font-weight:600;}
.buy{display:flex;gap:10px;margin-top:22px;}
.qty{width:76px;background:var(--s1);border:1px solid var(--line2);color:var(--tx);font:inherit;text-align:center;height:44px;}
.stock{font-size:13px;margin-top:14px;display:flex;align-items:center;gap:8px;color:#CFCBC4;}
.dot{width:8px;height:8px;border-radius:50%;background:var(--ok);display:inline-block;}
.dot.low{background:var(--warn);}
details.acc{border-top:1px solid var(--line);}
details.acc:last-of-type{border-bottom:1px solid var(--line);}
details.acc summary{list-style:none;cursor:pointer;padding:16px 0;font-weight:600;font-size:14px;display:flex;justify-content:space-between;}
details.acc summary:after{content:'+';color:var(--mu);font-weight:400;}
details.acc[open] summary:after{content:'–';}
details.acc div{padding:0 0 18px;color:#C9C5BE;font-size:14px;}
@media(max-width:900px){.pdp{grid-template-columns:1fr;gap:26px;}}

/* forms / auth */
.inp{width:100%;background:var(--s1);border:1px solid var(--line2);color:var(--tx);height:44px;padding:0 12px;font:inherit;font-size:14px;}
.inp:focus{outline:none;border-color:var(--acc);}
textarea.inp{height:80px;padding:10px 12px;resize:vertical;}
.lbl{display:block;font-size:13px;font-weight:600;margin:0 0 6px;}
.row{margin-bottom:16px;}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.row3{display:grid;grid-template-columns:2fr 1fr;gap:14px;}
.chk{display:flex;gap:10px;font-size:13px;color:#CFCBC4;align-items:flex-start;}
.alert{padding:12px 14px;font-size:14px;margin-bottom:18px;border-left:3px solid;}
.alert.err{background:#2A1715;border-color:var(--bad);color:#F4B9B0;}
.alert.ok{background:#16241A;border-color:var(--ok);color:#B9E5C0;}
.alert.info{background:#262012;border-color:var(--acc);color:#EAD49A;}
.auth{display:grid;grid-template-columns:1fr 1fr;min-height:calc(100vh - 99px);}
.auth .side{position:relative;overflow:hidden;}
.auth .side img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;}
.auth .side:after{content:'';position:absolute;inset:0;background:linear-gradient(0deg,rgba(10,11,13,.85),rgba(10,11,13,.1));}
.auth .side .cap{position:absolute;left:36px;bottom:34px;z-index:1;max-width:420px;}
.auth .side .cap b{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:28px;font-weight:600;line-height:1.1;display:block;margin-bottom:8px;}
.auth .side .cap span{font-size:14px;color:#D0CCC5;}
.auth .form{display:flex;align-items:center;justify-content:center;padding:40px 24px;}
.auth .box{width:100%;max-width:400px;}
.auth h1{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:32px;font-weight:600;margin-bottom:6px;}
.auth .sub{color:var(--mu);font-size:14px;margin-bottom:26px;}
.auth .alt{margin-top:22px;font-size:14px;color:var(--mu);}
.auth .alt a{color:var(--tx);border-bottom:1px solid var(--acc);}
.perks{margin-top:26px;border-top:1px solid var(--line);padding-top:18px;font-size:13px;color:var(--mu);}
.perks li{list-style:none;padding:4px 0;display:flex;gap:10px;}
.perks li:before{content:'';width:6px;height:6px;background:var(--acc);margin-top:7px;flex-shrink:0;}
@media(max-width:860px){.auth{grid-template-columns:1fr;}.auth .side{display:none;}}

/* cart / checkout */
.cart{display:grid;grid-template-columns:1fr 360px;gap:40px;margin-top:22px;align-items:start;}
.cl-row{display:grid;grid-template-columns:96px 1fr auto;gap:18px;padding:18px 0;border-bottom:1px solid var(--line);}
.cl-row:first-child{border-top:1px solid var(--line);}
.cl-row .ti{width:96px;height:120px;object-fit:cover;background:var(--s2);}
.cl-row .nm{font-weight:600;}
.cl-row .mt{font-size:13px;color:var(--mu);margin-top:2px;}
.cl-row form{display:inline-flex;gap:6px;align-items:center;margin-top:12px;}
.cl-row .rm{background:none;border:0;color:var(--mu);font:inherit;font-size:13px;cursor:pointer;border-bottom:1px solid var(--line2);}
.qsel{background:var(--s1);color:var(--tx);border:1px solid var(--line2);height:32px;padding:0 6px;font:inherit;font-size:13px;}
.summary{background:var(--s1);border:1px solid var(--line);padding:22px;position:sticky;top:84px;}
.summary h3{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:18px;font-weight:600;margin-bottom:14px;}
.sl{display:flex;justify-content:space-between;font-size:14px;padding:6px 0;color:#CFCBC4;}
.sl.tot{border-top:1px solid var(--line);margin-top:10px;padding-top:14px;font-size:17px;font-weight:700;color:var(--tx);}
.sl.sm{font-size:12px;color:var(--mu);}
.mini{display:flex;gap:12px;padding:10px 0;border-bottom:1px solid var(--line);font-size:13px;}
.mini img{width:52px;height:64px;object-fit:cover;}
.mini .q{color:var(--mu);}
.radio{border:1px solid var(--line2);padding:14px 16px;display:flex;gap:12px;align-items:flex-start;cursor:pointer;margin-bottom:-1px;font-size:14px;}
.radio input{margin-top:4px;accent-color:var(--acc);}
.radio .r{margin-left:auto;font-weight:600;white-space:nowrap;}
.radio small{display:block;color:var(--mu);font-size:12px;}
.ck-sec{margin-bottom:30px;}
.ck-sec h3{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:18px;font-weight:600;margin-bottom:14px;display:flex;gap:10px;align-items:center;}
.ck-sec h3 i{font-style:normal;font-family:'JetBrains Mono',monospace;font-size:12px;color:#111;background:var(--acc);width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;}
@media(max-width:900px){.cart{grid-template-columns:1fr;}}

/* account */
.acct{display:grid;grid-template-columns:220px 1fr;gap:40px;margin-top:22px;align-items:start;}
.acct-nav{border:1px solid var(--line);background:var(--s1);}
.acct-nav .who{padding:18px;border-bottom:1px solid var(--line);}
.acct-nav .who b{display:block;}
.acct-nav .who span{font-size:12px;color:var(--mu);word-break:break-all;}
.acct-nav a{display:block;padding:12px 18px;font-size:14px;color:#CFCBC4;border-bottom:1px solid var(--line);}
.acct-nav a:last-child{border-bottom:0;}
.acct-nav a.on{color:var(--tx);box-shadow:inset 3px 0 0 var(--acc);background:var(--s2);font-weight:600;}
.h1{font-family:'Oswald',sans-serif;text-transform:uppercase;font-size:34px;font-weight:600;line-height:1.1;}
.lead{color:var(--mu);font-size:14px;margin-top:4px;}
.ord{border:1px solid var(--line);background:var(--s1);margin-top:16px;}
.ord .oh{display:grid;grid-template-columns:repeat(4,auto) 1fr;gap:28px;padding:14px 18px;border-bottom:1px solid var(--line);font-size:13px;background:var(--s2);}
.ord .oh div span{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--mu);}
.ord .oh .act{justify-self:end;align-self:center;}
.ord .ob{display:flex;gap:16px;padding:16px 18px;align-items:center;}
.ord .ob img{width:64px;height:80px;object-fit:cover;background:var(--s2);}
.ord .ob .it{font-size:14px;}
.ord .ob .it small{display:block;color:var(--mu);font-size:12px;}
.pill{display:inline-block;font-size:11px;font-weight:700;padding:3px 9px;letter-spacing:.02em;}
.pill.s5{background:#17301C;color:var(--ok);}
.pill.s4,.pill.s3{background:#162536;color:#8FC1F0;}
.pill.s2{background:#33290F;color:var(--warn);}
.pill.s1{background:#3A1F14;color:#F0A774;}
.pill.s6{background:#2A2A2A;color:#BDBAB4;}
.empty{border:1px dashed var(--line2);padding:46px;text-align:center;color:var(--mu);margin-top:16px;}
@media(max-width:820px){.acct{grid-template-columns:1fr;}.ord .oh{grid-template-columns:1fr 1fr;}}

/* order detail */
.track{display:grid;grid-template-columns:repeat(5,1fr);margin:24px 0 8px;}
.track div{position:relative;padding-top:22px;font-size:12px;color:var(--mu);}
.track div:before{content:'';position:absolute;top:5px;left:0;right:0;height:2px;background:var(--line2);}
.track div:after{content:'';position:absolute;top:0;left:0;width:12px;height:12px;border-radius:50%;background:var(--bg);border:2px solid var(--line2);}
.track div.d:before{background:var(--acc);}
.track div.d:after{background:var(--acc);border-color:var(--acc);}
.track div b{display:block;color:var(--tx);font-size:13px;font-weight:600;}
.track div.x b{color:var(--mu);}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:22px;}
.card{border:1px solid var(--line);background:var(--s1);padding:18px;font-size:14px;}
.card h4{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--mu);font-weight:600;margin-bottom:10px;}
.card p{color:#D9D5CE;}
.card .k{color:var(--mu);font-size:12px;margin-top:10px;}
.card a.tl{color:var(--acc);border-bottom:1px solid rgba(224,160,0,.4);}
@media(max-width:900px){.cards{grid-template-columns:1fr;}}
.items{border:1px solid var(--line);background:var(--s1);margin-top:16px;}
.items .li{display:grid;grid-template-columns:64px 1fr auto auto;gap:18px;align-items:center;padding:14px 18px;border-bottom:1px solid var(--line);font-size:14px;}
.items .li img{width:64px;height:80px;object-fit:cover;background:var(--s2);}
.items .li small{display:block;color:var(--mu);font-size:12px;}
.items .tot{padding:14px 18px;max-width:380px;margin-left:auto;}
.techline{margin-top:16px;font-size:12px;color:var(--mu);border:1px solid var(--line);padding:12px 16px;display:flex;flex-wrap:wrap;gap:6px 26px;}
.techline b{color:#CFCBC4;font-weight:500;}
</style>
</head>
<body>

<div class="util"><div class="container">
  <span>Free EU shipping on orders over <b>€60</b></span>
  <span>Ships from Prague in 1–2 business days</span>
  <span>30-day returns</span>
  <span class="sp"></span>
  <span>EUR € · English</span>
</div></div>
<header class="top"><div class="container">
  <a class="logo" href="/">Bastion<b>Store</b></a>
  <nav class="mainnav">
    <a href="/shop" class="<?= $view==='shop' && empty($_GET['cat']) && empty($_GET['game']) ? 'on' : '' ?>">Shop all</a>
    <?php foreach (['apparel'=>'Apparel','outerwear'=>'Outerwear','headwear'=>'Headwear','accessories'=>'Accessories','prints'=>'Prints'] as $k=>$v): ?>
      <a href="/shop?cat=<?= $k ?>" class="<?= ($_GET['cat'] ?? '')===$k ? 'on' : '' ?>"><?= $v ?></a>
    <?php endforeach; ?>
    <a href="/shop?sale=1" class="sale">Sale</a>
  </nav>
  <div class="hd-r">
    <form class="search" action="/shop" method="get">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input name="q" placeholder="Search merch" value="<?= esc($_GET['q'] ?? '') ?>">
    </form>
    <?php if ($me): ?>
      <a class="lk" href="/account">Account</a>
      <a class="lk" href="/index.php?action=logout">Sign out</a>
    <?php else: ?>
      <a class="lk" href="/login">Sign in</a>
    <?php endif; ?>
    <a class="lk cartlk" href="/cart">Basket <span class="n"><?= $cartN ?></span></a>
  </div>
</div></header>

<?php
function card(array $p){
    $tag = '';
    if ($p['compare_at']) $tag = '<span class="tag sale">−' . round(100 - $p['price'] / $p['compare_at'] * 100) . '%</span>';
    elseif ($p['badge'] === 'Low stock') $tag = '<span class="tag low">Only ' . (int)$p['stock'] . ' left</span>';
    elseif ($p['badge']) $tag = '<span class="tag">' . esc($p['badge']) . '</span>';
    ob_start(); ?>
    <a class="pc" href="/products/<?= esc($p['slug']) ?>">
      <div class="im"><img loading="lazy" src="<?= esc(img($p['image'], 600, 750)) ?>" alt="<?= esc($p['name']) ?>"><?= $tag ?></div>
      <div class="gm"><?= esc($p['game']) ?></div>
      <div class="nm"><?= esc($p['name']) ?></div>
      <div class="pr"><?= money($p['price']) ?><?= $p['compare_at'] ? '<s>' . money($p['compare_at']) . '</s>' : '' ?></div>
      <?php if ($p['color']): ?><div class="cl"><?= esc($p['color']) ?></div><?php endif; ?>
    </a>
<?php return ob_get_clean(); }
?>

<?php if ($view === 'home'):
  $all = products($db); ?>
  <section class="hero">
    <img src="<?= esc(img('1519681393784-d120267933ba', 1800, 900)) ?>" alt="">
    <div class="container">
      <div class="kick">IRONFRONT 1985 · WINTER CAMPAIGN DROP</div>
      <h1>The Winter Campaign collection is here</h1>
      <p>A numbered run of 400 M-65 field parkas, plus washed caps and merino beanies with the 3rd Shock Army insignia. Designed with the Ironfront art team in Prague.</p>
      <div class="ctas">
        <a class="btn btn-acc" href="/products/ironfront-m65-field-parka">Shop the parka</a>
        <a class="btn btn-ghost" href="/shop?game=ironfront">View the collection</a>
      </div>
      <div class="meta">
        <div><b>23 / 400</b>parkas left</div>
        <div><b>9 Dec</b>last EU order date for Christmas</div>
      </div>
    </div>
  </section>

  <div class="container">
    <section class="sec">
      <div class="sec-h"><h2>Shop by game</h2></div>
      <div class="games">
        <a class="game" href="/shop?game=ironfront"><img src="<?= esc(img('1464822759023-fed622ff2c3b', 800, 520)) ?>" alt=""><div class="gt"><b>Ironfront 1985</b><span>5 items · Winter Campaign out now</span></div></a>
        <a class="game" href="/shop?game=coldwater"><img src="<?= esc(img('1478131143081-80f7f84ca84d', 800, 520)) ?>" alt=""><div class="gt"><b>Coldwater Ridge</b><span>3 items · Ranger collection</span></div></a>
        <a class="game" href="/shop?game=outpost"><img src="<?= esc(img('1550745165-9bc0b252726f', 800, 520)) ?>" alt=""><div class="gt"><b>Outpost Zero</b><span>2 items · Station crew gear</span></div></a>
      </div>
    </section>

    <section class="sec">
      <div class="sec-h"><h2>New this month</h2><a href="/shop">See all <?= count($all) ?> products</a></div>
      <div class="grid"><?php foreach (array_slice($all, 0, 8) as $p) echo card($p); ?></div>
    </section>

    <div class="svc">
      <div><b>Shipped from Prague</b><span>Orders placed before 14:00 CET leave our warehouse the same day.</span></div>
      <div><b>Free EU delivery over €60</b><span>Flat €3.90 in Czechia, €7.40 elsewhere in the EU, €9.90 UK, €12.50 US.</span></div>
      <div><b>30-day returns</b><span>Unworn items in original packaging. Prints and mugs are final sale.</span></div>
    </div>

    <div class="story">
      <img src="<?= esc(img('1586528116311-ad8dd3c8310d', 1000, 700)) ?>" alt="Warehouse shelves">
      <div class="tx">
        <div class="mono" style="font-size:12px;color:var(--acc)">FROM THE STUDIO</div>
        <h3>Packed by the same people who make the games</h3>
        <p>Bastion Store started in 2014 as a shelf of T-shirts next to the QA room. Today every order still ships from our own warehouse in Prague-Holešovice, and every design is signed off by the game's art director.</p>
        <p>Proceeds from the Outpost Zero desk mat go to the Czech Red Cross winter appeal until 31 December.</p>
        <a class="btn btn-ghost btn-sm" href="/shop?game=bastion" style="margin-top:8px">Shop studio basics</a>
      </div>
    </div>
  </div>

<?php elseif ($view === 'shop'):
  $where = '1'; $params = []; $title = 'Shop all';
  if (!empty($_GET['cat']) && isset($CATS[$_GET['cat']])) { $where .= ' AND category=?'; $params[] = $_GET['cat']; $title = $CATS[$_GET['cat']]; }
  $gameKey = $_GET['game'] ?? ''; $gameName = array_search($gameKey, $GAMES, true);
  if ($gameName) { $where .= ' AND game=?'; $params[] = $gameName; $title = $gameName; }
  if (!empty($_GET['sale'])) { $where .= ' AND compare_at IS NOT NULL'; $title = 'Sale'; }
  $q = trim($_GET['q'] ?? '');
  if ($q !== '') { $where .= ' AND (name LIKE ? OR game LIKE ? OR description LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); $title = 'Search: ' . $q; }
  $sort = ['price_asc'=>'price ASC','price_desc'=>'price DESC','new'=>'id DESC'][$_GET['sort'] ?? ''] ?? 'sort';
  $list = products($db, $where, $params, $sort);
  $countsCat = []; $countsGame = [];
  foreach (products($db) as $p) { $countsCat[$p['category']] = ($countsCat[$p['category']] ?? 0) + 1; $countsGame[$p['game']] = ($countsGame[$p['game']] ?? 0) + 1; }
  $qs = function(array $over) { $q = array_merge(array_intersect_key($_GET, array_flip(['cat','game','sort','q','sale'])), $over); $q = array_filter($q, fn($v) => $v !== null && $v !== ''); return '/shop' . ($q ? '?' . http_build_query($q) : ''); };
?>
  <div class="container">
    <div class="crumbs"><a href="/">Home</a><span>/</span><?= esc($title) ?></div>
    <div class="shop">
      <aside class="filters">
        <h4>Category</h4>
        <ul>
          <li><a href="<?= esc($qs(['cat'=>null])) ?>" class="<?= empty($_GET['cat']) ? 'on' : '' ?>">All<span><?= array_sum($countsCat) ?></span></a></li>
          <?php foreach ($CATS as $k=>$v): ?><li><a href="<?= esc($qs(['cat'=>$k])) ?>" class="<?= ($_GET['cat'] ?? '')===$k ? 'on' : '' ?>"><?= $v ?><span><?= $countsCat[$k] ?? 0 ?></span></a></li><?php endforeach; ?>
        </ul>
        <h4>Game</h4>
        <ul>
          <li><a href="<?= esc($qs(['game'=>null])) ?>" class="<?= !$gameName ? 'on' : '' ?>">All games<span><?= array_sum($countsGame) ?></span></a></li>
          <?php foreach ($GAMES as $g=>$k): ?><li><a href="<?= esc($qs(['game'=>$k])) ?>" class="<?= $gameName===$g ? 'on' : '' ?>"><?= esc($g) ?><span><?= $countsGame[$g] ?? 0 ?></span></a></li><?php endforeach; ?>
        </ul>
        <h4>Help</h4>
        <ul><li><a href="#">Size guide</a></li><li><a href="#">Shipping rates</a></li><li><a href="#">Returns</a></li></ul>
      </aside>
      <div>
        <div class="h1"><?= esc($title) ?></div>
        <div class="shop-bar" style="margin-top:14px">
          <span><?= count($list) ?> product<?= count($list)===1?'':'s' ?></span>
          <form method="get" action="/shop">
            <?php foreach (['cat','game','q','sale'] as $k) if (!empty($_GET[$k])): ?><input type="hidden" name="<?= $k ?>" value="<?= esc($_GET[$k]) ?>"><?php endif; ?>
            <select class="sel" name="sort" onchange="this.form.submit()">
              <?php foreach ([''=>'Featured','new'=>'Newest','price_asc'=>'Price: low to high','price_desc'=>'Price: high to low'] as $k=>$v): ?><option value="<?= $k ?>"<?= ($_GET['sort'] ?? '')===$k?' selected':'' ?>><?= $v ?></option><?php endforeach; ?>
            </select>
          </form>
        </div>
        <?php if ($list): ?><div class="grid" style="grid-template-columns:repeat(3,1fr)"><?php foreach ($list as $p) echo card($p); ?></div>
        <?php else: ?><div class="empty">Nothing matches that yet. Try another search, or <a href="/shop" style="color:var(--acc)">browse everything</a>.</div><?php endif; ?>
      </div>
    </div>
  </div>

<?php elseif ($view === 'product'):
  $p = $product; $sizes = explode(',', $p['sizes']); $multi = count($sizes) > 1;
  $gk = $GAMES[$p['game']] ?? '';
  $related = products($db, 'id<>? AND (game=? OR category=?)', [(string)$p['id'], $p['game'], $p['category']]);
  $low = $p['stock'] <= 10; ?>
  <div class="container">
    <div class="crumbs"><a href="/">Home</a><span>/</span><a href="/shop?cat=<?= esc($p['category']) ?>"><?= esc($CATS[$p['category']] ?? 'Shop') ?></a><span>/</span><?= esc($p['name']) ?></div>
    <div class="pdp">
      <div>
        <div class="main"><img id="mainimg" src="<?= esc(img($p['image'], 1000, 1250)) ?>" alt="<?= esc($p['name']) ?>"></div>
        <div class="thumbs">
          <?php foreach ([['center',''],['top','&crop=top'],['bottom','&crop=bottom'],['entropy','&crop=entropy']] as $i => [$lbl,$crop]): ?>
            <div class="<?= $i===0?'on':'' ?>" data-big="<?= esc(img($p['image'], 1000, 1250) . $crop) ?>" onclick="document.getElementById('mainimg').src=this.dataset.big;document.querySelectorAll('.thumbs div').forEach(function(d){d.className=''});this.className='on'" style="cursor:pointer"><img src="<?= esc(img($p['image'], 240, 240) . $crop) ?>" alt=""></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div>
        <a class="mono" style="font-size:12px;color:var(--acc);letter-spacing:.06em" href="/shop?game=<?= esc($gk) ?>"><?= esc(strtoupper($p['game'])) ?></a>
        <h1><?= esc($p['name']) ?></h1>
        <div class="price"><?= money($p['price']) ?><?= $p['compare_at'] ? '<s>' . money($p['compare_at']) . '</s>' : '' ?></div>
        <div class="vat">Incl. VAT · shipping calculated at checkout · SKU <span class="mono">STORE-<?= (int)$p['id'] ?></span></div>
        <form method="post" action="/index.php?action=cart_add">
          <input type="hidden" name="pid" value="<?= (int)$p['id'] ?>">
          <?php if ($p['color']): ?><div class="opt-l">Colour: <?= esc($p['color']) ?></div><?php endif; ?>
          <div class="opt-l"><?= $multi ? 'Size' : 'Format' ?><?php if ($multi && in_array($p['category'], ['apparel','outerwear'], true)): ?><a href="#">Size guide</a><?php endif; ?></div>
          <div class="sizes">
            <?php foreach ($sizes as $i => $s): ?><label><input type="radio" name="size" value="<?= esc($s) ?>"<?= ($multi ? ($s==='M' || (!in_array('M',$sizes,true) && $i===0)) : true) ? ' checked' : '' ?>><span><?= esc($s) ?></span></label><?php endforeach; ?>
          </div>
          <div class="buy">
            <select class="qty" name="qty"><?php for ($i=1;$i<=5;$i++): ?><option><?= $i ?></option><?php endfor; ?></select>
            <button class="btn btn-acc" style="flex:1">Add to basket</button>
          </div>
        </form>
        <div class="stock"><span class="dot<?= $low ? ' low' : '' ?>"></span><?= $low ? 'Only ' . (int)$p['stock'] . ' left — ships in 1–2 business days' : 'In stock — ships in 1–2 business days' ?></div>
        <div style="margin-top:26px">
          <details class="acc" open><summary>Description</summary><div><?= esc($p['description']) ?></div></details>
          <details class="acc"><summary>Materials &amp; care</summary><div><?= esc($p['materials']) ?></div></details>
          <details class="acc"><summary>Shipping &amp; returns</summary><div>Czechia €3.90 (PPL, 1–2 days) · EU €7.40 (DPD, 3–5 days) · UK €9.90 · US €12.50. Free standard EU shipping over €60. Express DHL +€9.00. Returns accepted within 30 days for unworn items.</div></details>
        </div>
      </div>
    </div>
    <?php if ($related): ?>
    <section class="sec">
      <div class="sec-h"><h2>You might also like</h2></div>
      <div class="grid"><?php foreach (array_slice($related, 0, 4) as $r) echo card($r); ?></div>
    </section>
    <?php endif; ?>
  </div>

<?php elseif ($view === 'cart'):
  [$lines, $sub] = cart_lines($db);
  $ctry = $me['country'] ?? 'CZ'; $ship = $lines ? shipping_eur($ctry, $sub, false) : 0; ?>
  <div class="container">
    <div class="crumbs"><a href="/">Home</a><span>/</span>Basket</div>
    <div class="h1" style="margin-top:14px">Your basket</div>
    <?php if (!$lines): ?>
      <div class="empty">Your basket is empty. <a href="/shop" style="color:var(--acc)">Continue shopping</a></div>
    <?php else: ?>
    <?php if (!empty($_GET['added'])): ?><div class="alert ok" style="margin-top:16px">Added to your basket.</div><?php endif; ?>
    <div class="cart">
      <div>
        <?php foreach ($lines as $l): $p = $l['p']; ?>
          <div class="cl-row">
            <a href="/products/<?= esc($p['slug']) ?>"><img class="ti" src="<?= esc(img($p['image'], 200, 250)) ?>" alt=""></a>
            <div>
              <div class="mono" style="font-size:11px;color:var(--mu)"><?= esc(strtoupper($p['game'])) ?></div>
              <a class="nm" href="/products/<?= esc($p['slug']) ?>"><?= esc($p['name']) ?></a>
              <div class="mt"><?= esc($p['color'] ? $p['color'] . ' · ' : '') ?><?= esc($l['size']) ?> · <?= money($p['price']) ?></div>
              <form method="post" action="/index.php?action=cart_update">
                <input type="hidden" name="key" value="<?= esc($l['key']) ?>">
                <select class="qsel" name="qty" onchange="this.form.submit()"><?php for ($i=1;$i<=10;$i++): ?><option<?= $i===$l['qty']?' selected':'' ?>><?= $i ?></option><?php endfor; ?></select>
              </form>
              <form method="post" action="/index.php?action=cart_update"><input type="hidden" name="key" value="<?= esc($l['key']) ?>"><input type="hidden" name="qty" value="0"><button class="rm">Remove</button></form>
            </div>
            <div style="font-weight:600"><?= money($l['line']) ?></div>
          </div>
        <?php endforeach; ?>
        <a href="/shop" style="display:inline-block;margin-top:18px;font-size:14px;color:var(--mu);border-bottom:1px solid var(--line2)">← Continue shopping</a>
      </div>
      <div class="summary">
        <h3>Order summary</h3>
        <div class="sl"><span>Subtotal</span><span><?= money($sub) ?></span></div>
        <div class="sl"><span>Shipping to <?= esc($COUNTRIES[$ctry]) ?></span><span><?= $ship > 0 ? money($ship) : 'Free' ?></span></div>
        <?php if ($sub < 60 && $ctry !== 'GB' && $ctry !== 'US'): ?><div class="sl sm"><span>Add <?= money(60 - $sub) ?> for free EU shipping</span></div><?php endif; ?>
        <div class="sl tot"><span>Total</span><span><?= money($sub + $ship) ?></span></div>
        <div class="sl sm"><span>Includes VAT where applicable</span></div>
        <a class="btn btn-acc btn-wide" style="margin-top:16px" href="/checkout">Checkout</a>
        <div class="pay" style="margin-top:14px;justify-content:center"><span>PayPal</span><span>SEPA</span><span>VISA</span><span>MC</span></div>
      </div>
    </div>
    <?php endif; ?>
  </div>

<?php elseif ($view === 'checkout'):
  [$lines, $sub] = cart_lines($db);
  if (!$lines && !$error): ?>
    <div class="container"><div class="empty" style="margin-top:40px">Your basket is empty. <a href="/shop" style="color:var(--acc)">Continue shopping</a></div></div>
  <?php else:
  $v = fn($k, $d = '') => esc($_POST[$k] ?? $d);
  $ctry = $_POST['country'] ?? ($me['country'] ?: 'CZ'); ?>
  <div class="container">
    <div class="crumbs"><a href="/cart">Basket</a><span>/</span>Checkout</div>
    <div class="h1" style="margin-top:14px">Checkout</div>
    <form method="post" action="/checkout" class="cart">
      <div>
        <?php if ($error): ?><div class="alert err"><?= esc($error) ?></div><?php endif; ?>
        <div class="ck-sec">
          <h3><i>1</i>Contact</h3>
          <div class="row"><label class="lbl">Email</label><input class="inp" value="<?= esc($me['email']) ?>" disabled></div>
          <div class="row"><label class="lbl">Phone (for the courier)</label><input class="inp" name="phone" value="<?= $v('phone', $me['phone']) ?>" placeholder="+420 600 000 000"></div>
        </div>
        <div class="ck-sec">
          <h3><i>2</i>Delivery address</h3>
          <div class="row"><label class="lbl">Full name</label><input class="inp" name="ship_name" value="<?= $v('ship_name', $me['name']) ?>"></div>
          <div class="row"><label class="lbl">Street and number</label><input class="inp" name="line1" value="<?= $v('line1', $me['address_line']) ?>"></div>
          <div class="row3 row"><div><label class="lbl">City</label><input class="inp" name="city" value="<?= $v('city', $me['city']) ?>"></div><div><label class="lbl">Postcode</label><input class="inp" name="postcode" value="<?= $v('postcode', $me['postcode']) ?>"></div></div>
          <div class="row"><label class="lbl">Country</label><select class="inp" name="country"><?php foreach ($COUNTRIES as $k=>$n): ?><option value="<?= $k ?>"<?= $ctry===$k?' selected':'' ?>><?= esc($n) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="ck-sec">
          <h3><i>3</i>Delivery method</h3>
          <label class="radio"><input type="radio" name="delivery" value="standard" checked><div>Standard<small>PPL in Czechia, DPD in the EU, USPS to the US · 2–5 business days</small></div><span class="r"><?= shipping_eur($ctry, $sub, false) > 0 ? money(shipping_eur($ctry, $sub, false)) : 'Free' ?></span></label>
          <label class="radio"><input type="radio" name="delivery" value="express"><div>Express<small>DHL Express · next business day in the EU</small></div><span class="r"><?= money(shipping_eur($ctry, $sub, true)) ?></span></label>
        </div>
        <div class="ck-sec">
          <h3><i>4</i>Payment</h3>
          <label class="radio"><input type="radio" name="payment" value="paypal" checked><div>PayPal<small>Pay with your PayPal balance or a card saved in PayPal</small></div></label>
          <label class="radio"><input type="radio" name="payment" value="bank"><div>Bank transfer (SEPA)<small>We ship once the payment arrives, usually within 1 business day</small></div></label>
        </div>
        <div class="ck-sec">
          <h3><i>5</i>Note for the warehouse <span style="font-family:Inter;font-size:12px;color:var(--mu);text-transform:none;font-weight:400">optional</span></h3>
          <textarea class="inp" name="customer_note" placeholder="Gift message, delivery instructions…"><?= $v('customer_note') ?></textarea>
        </div>
      </div>
      <div class="summary">
        <h3>Your order</h3>
        <?php foreach ($lines as $l): ?>
          <div class="mini"><img src="<?= esc(img($l['p']['image'], 120, 150)) ?>" alt=""><div style="flex:1"><?= esc($l['p']['name']) ?><div class="q"><?= esc($l['size']) ?> · Qty <?= $l['qty'] ?></div></div><div><?= money($l['line']) ?></div></div>
        <?php endforeach; ?>
        <div class="sl" style="margin-top:8px"><span>Subtotal</span><span><?= money($sub) ?></span></div>
        <div class="sl"><span>Shipping</span><span id="ckShip"></span></div>
        <div class="sl sm"><span id="ckVat"></span></div>
        <div class="sl tot"><span>Total</span><span id="ckTot"></span></div>
        <button class="btn btn-acc btn-wide" style="margin-top:16px">Place order</button>
        <div class="sl sm" style="margin-top:10px"><span>By placing your order you agree to our Terms of Sale and Privacy Policy.</span></div>
      </div>
    </form>
  </div>
  <script>
    (function(){
      var SUB = <?= json_encode(round($sub, 2)) ?>, VAT = <?= json_encode($VAT) ?>, NAMES = <?= json_encode($COUNTRIES) ?>;
      var f = document.querySelector('form.cart');
      function ship(c, express){ var eu = c!=='GB' && c!=='US'; var b = c==='CZ'?3.90:(c==='GB'?9.90:(c==='US'?12.50:7.40)); if (eu && SUB>=60 && !express) b=0; return b+(express?9:0); }
      function eur(v){ return '€'+v.toFixed(2); }
      function upd(){
        var c = f.country.value, ex = f.delivery.value==='express', s = ship(c, ex), v = VAT[c]||0;
        var r = f.querySelectorAll('.radio .r'); r[0].textContent = ship(c,false)>0?eur(ship(c,false)):'Free'; r[1].textContent = eur(ship(c,true));
        document.getElementById('ckShip').textContent = s>0?eur(s):'Free';
        document.getElementById('ckVat').textContent = v ? 'Includes '+v+'% VAT ('+eur((SUB+s)*v/(100+v))+') · delivery to '+NAMES[c] : 'No VAT charged · delivery to '+NAMES[c];
        document.getElementById('ckTot').textContent = eur(SUB+s);
      }
      f.addEventListener('change', upd); upd();
    })();
  </script>
  <?php endif; ?>

<?php elseif ($view === 'account' || $view === 'details'): ?>
  <div class="container">
    <div class="crumbs"><a href="/">Home</a><span>/</span>Account</div>
    <div class="acct">
      <aside class="acct-nav">
        <div class="who"><b><?= esc($me['name']) ?></b><span><?= esc($me['email']) ?></span></div>
        <a href="/account" class="<?= $view==='account'?'on':'' ?>">Orders</a>
        <a href="/account/details" class="<?= $view==='details'?'on':'' ?>">Account details</a>
        <a href="/shop">Continue shopping</a>
        <a href="/index.php?action=logout">Sign out</a>
      </aside>
      <div>
      <?php if ($view === 'account'): ?>
        <div class="h1">My orders</div>
        <div class="lead">Order history and confirmations for <?= esc($me['email']) ?>.</div>
        <?php if (!$myOrders): ?>
          <div class="empty">You haven't ordered anything yet.<br><a class="btn btn-acc btn-sm" href="/shop" style="margin-top:14px">Browse the shop</a></div>
        <?php else: foreach ($myOrders as $o):
          $its = json_decode($o['items_json'] ?: '[]', true) ?: []; $first = $its[0] ?? null;
          $fp = $first ? product_by($db, 'id', (int)$first['id']) : null; $n = array_sum(array_column($its, 'quantity')); $s = (int)$o['order_status_id']; ?>
          <div class="ord">
            <div class="oh">
              <div><span>Order</span><span class="mono" style="color:var(--tx);font-size:13px;text-transform:none;letter-spacing:0">#<?= (int)$o['id'] ?></span></div>
              <div><span>Placed</span><?= esc(date('d M Y', strtotime($o['created_at']))) ?></div>
              <div><span>Total</span><?= money($o['total'], $o['currency_code']) ?></div>
              <div><span>Ship to</span><?= esc($o['ship_name'] ?: $o['bill_name']) ?></div>
              <div class="act"><a class="btn btn-ghost btn-sm" href="/account/orders/<?= (int)$o['id'] ?>">View order</a></div>
            </div>
            <div class="ob">
              <?php if ($fp): ?><img src="<?= esc(img($fp['image'], 130, 160)) ?>" alt=""><?php endif; ?>
              <div class="it">
                <span class="pill s<?= $s ?>"><?= esc($STATUS[$s] ?? 'Processing') ?></span>
                <div style="margin-top:6px"><?= esc($first['name'] ?? 'Order') ?><?= count($its) > 1 ? ' and ' . (count($its) - 1) . ' more' : '' ?></div>
                <small><?= $n ?> item<?= $n===1?'':'s' ?><?= $o['tracking_no'] ? ' · ' . esc($o['carrier']) . ' ' . esc($o['tracking_no']) : '' ?></small>
              </div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      <?php else: ?>
        <div class="h1">Account details</div>
        <div class="lead">Used to pre-fill checkout. We never share your details with third parties.</div>
        <?php if (!empty($_GET['saved'])): ?><div class="alert ok" style="margin-top:16px">Your details have been saved.</div><?php endif; ?>
        <form method="post" action="/account/details" style="margin-top:20px;max-width:560px">
          <div class="row2 row"><div><label class="lbl">Full name</label><input class="inp" name="name" value="<?= esc($me['name']) ?>"></div><div><label class="lbl">Phone</label><input class="inp" name="phone" value="<?= esc($me['phone']) ?>"></div></div>
          <div class="row"><label class="lbl">Email</label><input class="inp" value="<?= esc($me['email']) ?>" disabled></div>
          <div class="row"><label class="lbl">Street and number</label><input class="inp" name="address_line" value="<?= esc($me['address_line']) ?>"></div>
          <div class="row3 row"><div><label class="lbl">City</label><input class="inp" name="city" value="<?= esc($me['city']) ?>"></div><div><label class="lbl">Postcode</label><input class="inp" name="postcode" value="<?= esc($me['postcode']) ?>"></div></div>
          <div class="row"><label class="lbl">Country</label><select class="inp" name="country"><?php foreach ($COUNTRIES as $k=>$n): ?><option value="<?= $k ?>"<?= $me['country']===$k?' selected':'' ?>><?= esc($n) ?></option><?php endforeach; ?></select></div>
          <label class="chk row"><input type="checkbox" name="newsletter"<?= $me['newsletter'] ? ' checked' : '' ?>> Email me about new drops and restocks (about twice a month).</label>
          <button class="btn btn-acc">Save details</button>
        </form>
      <?php endif; ?>
      </div>
    </div>
  </div>

<?php elseif ($view === 'confirm'): ?>
  <div class="container">
    <div class="crumbs"><a href="/account">Account</a><span>/</span><a href="/account">Orders</a><span>/</span>#<?= (int)$confirmId ?></div>
    <?php if (!empty($_GET['placed'])): ?><div class="alert ok" style="margin-top:16px">Thank you — your order has been placed. A confirmation email is on its way.</div><?php endif; ?>
    <div id="oBody" style="margin-top:14px;color:var(--mu)">Loading order…</div>
  </div>
  <script>
    var ORDER_ID = <?= (int)$confirmId ?>;
    function esc(s){var d=document.createElement('div');d.textContent=(s==null?'':String(s));return d.innerHTML;}
    function money(v,c){var sym={EUR:'€',CZK:'Kč',USD:'$',GBP:'£',PLN:'zł'}[c]||c;var n=Number(v||0).toFixed(2);return (c==='CZK'||c==='PLN')?n+' '+sym:sym+n;}
    function fd(s){if(!s)return '';var d=new Date(s.replace(' ','T'));return d.toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});}
    // The confirmation page loads the order from the JSON API, as in the real store.
    fetch('/order/' + ORDER_ID + '?confirmed=true', {
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'
    }).then(function(r){return r.json();}).then(function(o){
      var box=document.getElementById('oBody');
      if(!o || o.error){ box.innerHTML='<div class="empty">We couldn\'t find that order.</div>'; return; }
      var c=(o.currency&&o.currency.code)||'EUR', s=Number(o.order_status_id), b=o.billing||{}, sh=o.shipping||{}, items=o.order_items||[];
      var h='';
      h+='<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap">'
        +'<div><div class="h1">Order #'+esc(o.id)+'</div><div class="lead">Placed '+esc(fd(o.created_at))+(o.invoice_number?' · Invoice <span class="mono">'+esc(o.invoice_number)+'</span>':'')+'</div></div>'
        +'<span class="pill s'+s+'" style="font-size:12px;padding:5px 12px">'+esc(o.order_status||'')+'</span></div>';
      if(s===6){ h+='<div class="alert info" style="margin-top:18px">This order was refunded to the original payment method.</div>'; }
      else {
        var steps=[['Placed',o.created_at,1],['Paid',o.paid_at,2],['Packed',null,3],['Shipped',o.shipped_at,4],['Delivered',o.delivered_at,5]];
        h+='<div class="track">'; steps.forEach(function(st){ var done=s>=st[2]||(st[2]===2&&o.paid_at); h+='<div class="'+(done?'d':'x')+'"><b>'+st[0]+'</b>'+(done&&st[1]?esc(fd(st[1])):(done?'Done':'—'))+'</div>'; }); h+='</div>';
      }
      var pay='';
      if(o.payment_method==='PayPal'){ pay='PayPal'+(o.payer?'<div class="k">PayPal account</div><p>'+esc(o.payer.email)+'</p><div class="k">Payer ID</div><p class="mono">'+esc(o.payer.payer_id)+'</p>':''); }
      else if(o.card){ pay=esc(o.card.brand)+' ending '+esc(o.card.last4); }
      else { pay='Bank transfer (SEPA)'+(s===1?'<div class="k">Pay to</div><p class="mono" style="font-size:12px">CZ65 0800 0000 1920 0014 5399<br>Variable symbol '+esc(o.id)+'</p>':''); }
      h+='<div class="cards">'
        +'<div class="card"><h4>Delivery address</h4><p>'+esc(sh.name)+'<br>'+esc(sh.line1||'—')+'<br>'+esc((sh.postcode||'')+' '+(sh.city||''))+'<br>'+esc(sh.country_name||sh.country||'')+'</p><div class="k">Phone</div><p>'+esc(sh.phone||'—')+'</p></div>'
        +'<div class="card"><h4>Delivery</h4><p>'+esc(sh.method||'Standard')+'</p>'
          +(o.tracking?'<div class="k">Tracking number</div><p><a class="tl mono" href="'+esc(o.tracking.url)+'" target="_blank" rel="noopener">'+esc(o.tracking.number)+'</a></p>':'<div class="k">Tracking</div><p>Available once your parcel ships</p>')
          +(o.customer_note?'<div class="k">Your note</div><p>'+esc(o.customer_note)+'</p>':'')+'</div>'
        +'<div class="card"><h4>Payment</h4><p>'+pay+'</p><div class="k">Transaction</div><p class="mono" style="font-size:12px;word-break:break-all">'+esc(o.transaction_id||'—')+'</p><div class="k">Payment status</div><p>'+esc(o.note)+'</p></div>'
        +'</div>';
      h+='<div class="items">';
      items.forEach(function(it){ var opt={}; try{opt=JSON.parse(it.options)||{};}catch(e){}
        var nm=it.url?'<a href="'+esc(it.url)+'">'+esc(it.name)+'</a>':esc(it.name);
        h+='<div class="li">'+(it.image?'<img src="'+esc(it.image)+'" alt="">':'<div></div>')+'<div>'+nm+'<small>'+esc([it.color,opt.Size?'Size '+opt.Size:''].filter(Boolean).join(' · '))+'</small><small class="mono">'+esc(it.sku)+'</small></div><div style="color:var(--mu)">× '+esc(it.quantity)+'</div><div style="font-weight:600">'+money(it.final_price,c)+'</div></div>';
      });
      h+='<div class="tot">'
        +'<div class="sl"><span>Subtotal</span><span>'+money(o.price_subtotal,c)+'</span></div>'
        +(o.discount?'<div class="sl"><span>Discount'+(o.coupon?' ('+esc(o.coupon)+')':'')+'</span><span>−'+money(o.discount,c)+'</span></div>':'')
        +'<div class="sl"><span>Shipping</span><span>'+(Number(o.shipping_price)>0?money(o.shipping_price,c):'Free')+'</span></div>'
        +'<div class="sl"><span>'+(sh.country==='US'?'Sales tax':'Incl. VAT')+'</span><span>'+money(o.tax,c)+'</span></div>'
        +'<div class="sl tot"><span>Total</span><span>'+money(o.price_total,c)+'</span></div></div></div>';
      h+='<div class="techline"><span>Billed to <b>'+esc(b.name)+'</b> · '+esc(b.email)+'</span><span>Placed from <b class="mono">'+esc(o.ip_address)+'</b></span>'+(o.user_agent?'<span>Device <b>'+esc(o.user_agent)+'</b></span>':'')+'</div>';
      h+='<div style="margin-top:22px;display:flex;gap:10px;flex-wrap:wrap"><a class="btn btn-ghost btn-sm" href="#" onclick="window.print();return false">Print receipt</a><a class="btn btn-ghost btn-sm" href="/account">Back to orders</a>'
        +'<span style="margin-left:auto;font-size:13px;color:var(--mu);align-self:center">Questions? support@bastion-store.test — quote order #'+esc(o.id)+'</span></div>';
      box.style.color=''; box.innerHTML=h;
    }).catch(function(){ document.getElementById('oBody').innerHTML='<div class="empty">Could not load this order.</div>'; });
  </script>

<?php elseif ($view === 'auth'):
  $isRegister = $action === 'register'; ?>
  <div class="auth">
    <div class="side">
      <img src="<?= esc(img($isRegister ? '1544022613-e87ca75a784a' : '1464822759023-fed622ff2c3b', 1200, 1200)) ?>" alt="">
      <div class="cap"><b><?= $isRegister ? 'Early access to every drop' : 'Welcome back' ?></b><span><?= $isRegister ? 'Members hear about limited runs like the M-65 parka 48 hours before everyone else.' : 'Track parcels, download invoices and reorder in a couple of clicks.' ?></span></div>
    </div>
    <div class="form"><div class="box">
      <h1><?= $isRegister ? 'Create account' : 'Sign in' ?></h1>
      <div class="sub"><?= $isRegister ? 'One account for every Bastion Interactive game store order.' : 'Use the email you ordered with.' ?></div>
      <?php if ($error): ?><div class="alert err"><?= esc($error) ?></div><?php endif; ?>
      <?php if (!empty($_SESSION['after_login']) && !$error): ?><div class="alert info">Please sign in to continue.</div><?php endif; ?>
      <form method="POST" action="<?= $isRegister ? '/register' : '/login' ?>">
        <?php if ($isRegister): ?><div class="row"><label class="lbl">Full name</label><input class="inp" name="name" placeholder="Jane Doe" required value="<?= esc($_POST['name'] ?? '') ?>"></div><?php endif; ?>
        <div class="row"><label class="lbl">Email</label><input class="inp" type="email" name="email" placeholder="you@example.com" required value="<?= esc($_POST['email'] ?? '') ?>"></div>
        <div class="row"><label class="lbl" style="display:flex;justify-content:space-between">Password<?php if (!$isRegister): ?><a href="#" style="font-weight:400;color:var(--mu)">Forgot password?</a><?php endif; ?></label><input class="inp" type="password" name="password" placeholder="<?= $isRegister ? 'At least 6 characters' : '' ?>" required></div>
        <?php if ($isRegister): ?>
          <div class="row"><label class="lbl">Country</label><select class="inp" name="country"><?php foreach ($COUNTRIES as $k=>$n): ?><option value="<?= $k ?>"><?= esc($n) ?></option><?php endforeach; ?></select></div>
          <label class="chk row"><input type="checkbox" name="newsletter"> Email me about new drops and restocks.</label>
        <?php endif; ?>
        <button class="btn btn-acc btn-wide"><?= $isRegister ? 'Create account' : 'Sign in' ?></button>
      </form>
      <div class="alt"><?= $isRegister ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Bastion Store? <a href="/register">Create an account</a>' ?></div>
      <?php if ($isRegister): ?><ul class="perks"><li>Order history and invoices in one place</li><li>Faster checkout with saved address</li><li>48-hour early access to limited drops</li></ul><?php endif; ?>
    </div></div>
  </div>

<?php else: ?>
  <div class="container"><div class="empty" style="margin-top:40px">That page doesn't exist. <a href="/" style="color:var(--acc)">Back to the store</a></div></div>
<?php endif; ?>

<?php if ($view !== 'auth'): ?>
<footer class="ft"><div class="container">
  <div class="cols">
    <div>
      <a class="logo" href="/">Bastion<b>Store</b></a>
      <p class="about">The official store for Ironfront 1985, Coldwater Ridge and Outpost Zero. Designed and shipped by Bastion Interactive in Prague.</p>
      <form class="nl" onsubmit="this.innerHTML='<span style=&quot;font-size:13px;color:var(--ok)&quot;>Thanks — check your inbox to confirm.</span>';return false;"><input type="email" placeholder="Email for drop alerts" required><button class="btn btn-acc btn-sm" style="height:40px">Sign up</button></form>
    </div>
    <div><h4>Shop</h4><ul><li><a href="/shop?cat=apparel">Apparel</a></li><li><a href="/shop?cat=outerwear">Outerwear</a></li><li><a href="/shop?cat=headwear">Headwear</a></li><li><a href="/shop?cat=accessories">Accessories</a></li><li><a href="/shop?cat=prints">Prints</a></li></ul></div>
    <div><h4>Help</h4><ul><li><a href="#">Shipping rates</a></li><li><a href="#">Returns &amp; exchanges</a></li><li><a href="#">Size guide</a></li><li><a href="/account">Track an order</a></li><li><a href="#">Contact us</a></li></ul></div>
    <div><h4>Bastion Interactive</h4><ul><li><a href="#">Our games</a></li><li><a href="#">Careers</a></li><li><a href="#">Press</a></li><li><a href="#">Terms of sale</a></li><li><a href="#">Privacy policy</a></li></ul></div>
  </div>
  <div class="legal">
    <span>© 2026 Bastion Interactive a.s. · Dělnická 213/12, 170 00 Praha 7 · IČO 27654321 · DIČ CZ27654321</span>
    <span class="pay"><span>PayPal</span><span>SEPA</span><span>VISA</span><span>MC</span></span>
  </div>
</div></footer>
<?php endif; ?>
</body>
</html>
