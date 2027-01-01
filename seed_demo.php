<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!in_array('--local',$argv,true)){fwrite(STDERR,"Demo seeder hanya berjalan dengan opt-in lokal: php seed_demo.php --local\nJangan jalankan di production.\n");exit(2);}
require __DIR__.'/config.php';
if(!in_array($dbHost,['127.0.0.1','localhost'],true) || $dbName!=='petmart_palembang' || getenv('APP_ENV')==='production') { fwrite(STDERR,"Seeder dibatasi ke database petmart_palembang di localhost.\n");exit(2); }
$pdo=db();
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$pdo->exec("INSERT IGNORE INTO roles(name) VALUES ('super_admin'),('admin'),('seller'),('customer')");
$pdo->beginTransaction();
function userId(PDO $db,string $email):int{$q=$db->prepare('SELECT id FROM users WHERE email=?');$q->execute([$email]);return (int)$q->fetchColumn();}
function ensureUser(PDO $db,string $name,string $email,string $phone,string $password,string $role,string $address=''):int{
    $q=$db->prepare('INSERT INTO users(role_id,name,email,phone,password,address) SELECT id,?,?,?,?,? FROM roles WHERE name=? ON DUPLICATE KEY UPDATE name=VALUES(name),phone=VALUES(phone),password=VALUES(password),address=VALUES(address),active=1');
    $q->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT),$address,$role]);return userId($db,$email);
}
try{
    $admins=[['Administrator Utama','admin1@petmart.test','super_admin'],['Admin Operasional','admin2@petmart.test','admin']];
    foreach($admins as [$name,$email,$role])ensureUser($pdo,$name,$email,'081200000001','Admin@12345',$role);

    $shops=[
      ['Paw House Palembang','pawhouse@petmart.test','Jl. Demang Lebar Daun No. 18, Ilir Barat I',-2.9762,104.7332,'081271000001'],
      ['Meow Petshop','meow@petmart.test','Jl. Jenderal Sudirman No. 42, Ilir Timur I',-2.9871,104.7568,'081271000002'],
      ['Happy Paws','happypaws@petmart.test','Jl. Basuki Rahmat No. 115, Kemuning',-2.9538,104.7481,'081271000003'],
      ['Kitty Corner','kittycorner@petmart.test','Jl. Veteran No. 21, Ilir Timur II',-2.9888,104.7752,'081271000004'],
      ['PetZone Palembang','petzone@petmart.test','Jl. POM IX, Lorok Pakjo',-2.9764,104.7447,'081271000005'],
      ['Doggy World','doggyworld@petmart.test','Jl. Angkatan 45 No. 8, Ilir Barat I',-2.9691,104.7387,'081271000006'],
      ['Paws & Claws','pawsclaws@petmart.test','Jl. Kolonel H. Burlian, Sukarami',-2.9258,104.7112,'081271000007'],
      ['Animal Care Shop','animalcare@petmart.test','Jl. Kapten A. Rivai No. 9, Ilir Barat I',-2.9862,104.7462,'081271000008'],
      ['Pet Paradise','petparadise@petmart.test','Jl. R. Sukamto No. 32, Ilir Timur II',-2.9566,104.7789,'081271000009'],
      ['Rumah Hewan','rumahhewan@petmart.test','Jl. MP Mangkunegara, Kalidoni',-2.9469,104.7981,'081271000010'],
      ['Whisker House Palembang','whiskerhouse@petmart.test','Jl. Angkatan 66 No. 24, Pipa Reja',-2.9451,104.7516,'081271000011'],
      ['Bark & Bath Petshop','barkbath@petmart.test','Jl. Mayor Ruslan No. 38, Ilir Timur II',-2.9794,104.7702,'081271000012'],
      ['Kicau Nusantara','kicaunusantara@petmart.test','Jl. Residen Abdul Rozak No. 16, Kalidoni',-2.9517,104.7988,'081271000013'],
      ['Aqua Palembang','aquapalembang@petmart.test','Jl. R Sukamto No. 88, 8 Ilir',-2.9658,104.7812,'081271000014'],
      ['Bunny & Hamster House','bunnyhamster@petmart.test','Jl. MP Mangkunegara No. 51, Kenten',-2.9442,104.8073,'081271000015'],
      ['Reptile Haven Palembang','reptilehaven@petmart.test','Jl. Sukabangun II No. 20, Sukarami',-2.9364,104.7381,'081271000016'],
    ];
    $shopIds=[];$shopImages=[];$shopOwners=[];
    foreach($shops as $i=>$shop){[$name,$email,$address,$lat,$lng,$phone]=$shop;$owner='Pemilik '.explode(' ', $name)[0];$ownerId=ensureUser($pdo,$owner,$email,$phone,'Mitra@12345','seller',$address);$shopOwners[$i]=$ownerId;
      $logo='assets/petshop-placeholder.svg';$q=$pdo->prepare('INSERT INTO petshops(user_id,name,description,address,lat,lng,logo_url,cover_url,opening_time,closing_time,status,is_open) VALUES(?,?,?,?,?,?,?,?,?,?,\'approved\',?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),address=VALUES(address),lat=VALUES(lat),lng=VALUES(lng),logo_url=VALUES(logo_url),cover_url=VALUES(cover_url),opening_time=VALUES(opening_time),closing_time=VALUES(closing_time),status=\'approved\',is_open=VALUES(is_open)');
      $q->execute([$ownerId,$name,'Petshop lokal pilihan di Palembang dengan layanan ramah untuk hewan kesayangan.',$address,$lat,$lng,$logo,$logo,'08:00:00','21:00:00',($i%4===0?0:1)]);$q=$pdo->prepare('SELECT id FROM petshops WHERE user_id=?');$q->execute([$ownerId]);$shopIds[$i]=(int)$q->fetchColumn();$shopImages[$i]=$logo;
      for($day=1;$day<=7;$day++)$pdo->prepare('INSERT INTO petshop_operating_hours(petshop_id,weekday,opens_at,closes_at,is_closed) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE opens_at=VALUES(opens_at),closes_at=VALUES(closes_at),is_closed=VALUES(is_closed)')->execute([$shopIds[$i],$day,'08:00:00','21:00:00',($day===7&&$i%3===0)?1:0]);
    }
    $customerNames=['Ahmad Rizky','Siti Aulia','Muhammad Farhan','Putri Amelia','Dimas Pratama','Nabila Zahra','Rian Saputra','Alya Safitri','Fajar Ramadhan','Indah Permata'];
    $customerEmails=['ahmad','siti','farhan','putri','dimas','nabila','rian','alya','fajar','indah'];$customerIds=[];$customerAddresses=[];
    foreach($customerNames as $i=>$name){$email=$customerEmails[$i].'@petmart.test';$address=['Jl. Merdeka','Jl. Rajawali','Jl. Srijaya','Jl. Ariodillah','Jl. Talang Kerangga'][$i%5].' No. '.(10+$i).', Palembang';$customerAddresses[$i]=$address;$customerIds[$i]=ensureUser($pdo,$name,$email,'081280000'.str_pad((string)($i+1),3,'0',STR_PAD_LEFT),'Pelanggan@12345','customer',$address);$pdo->prepare('INSERT IGNORE INTO customers(user_id) VALUES(?)')->execute([$customerIds[$i]]);$q=$pdo->prepare('INSERT INTO addresses(user_id,label,recipient,phone,address,lat,lng,is_default) SELECT ?,\'Rumah\',?,?,?,?,?,1 WHERE NOT EXISTS(SELECT 1 FROM addresses WHERE user_id=? AND label=\'Rumah\')');$q->execute([$customerIds[$i],$name,'081280000'.str_pad((string)($i+1),3,'0',STR_PAD_LEFT),$address,-2.98+($i*.003),104.73+($i*.004),$customerIds[$i]]);}

    $categoryTree=[
      'Makanan kucing'=>['Makanan kering kucing','Makanan basah kucing','Makanan kitten','Snack kucing','Susu kucing'],
      'Makanan anjing'=>['Makanan kering anjing','Makanan puppy','Makanan basah anjing','Dog treats','Dental chew'],
      'Makanan burung'=>['Voer burung','Pakan kenari','Pakan lovebird','Millet'],
      'Makanan ikan'=>['Pelet ikan','Pakan ikan cupang'],
      'Aksesoris'=>['Aksesoris kucing','Aksesoris anjing'],
      'Pasir'=>['Pasir bentonite','Pasir tofu'],
      'Kebersihan'=>['Pet wipes','Penghilang bau'],
      'Vitamin'=>['Vitamin hewan','Minyak ikan','Suplemen probiotik','Susu kucing'],
      'Perawatan'=>['Shampoo hewan','Pembersih telinga'],
      'Kandang'=>['Kandang hewan','Cat tree','Rumah hewan'],
      'Perlengkapan grooming'=>['Sisir dan grooming','Gunting kuku'],
      'Perlengkapan aquarium'=>['Aquarium','Filter aquarium','Tanaman aquarium'],
      'Perlengkapan hewan kecil'=>['Makanan hamster','Bedding hamster','Makanan kelinci'],
      'Obat dan kesehatan hewan'=>['Perawatan kesehatan hewan'],
      'Kebutuhan lainnya'=>['Kebutuhan umum'],
      'Perlengkapan reptil'=>[],
      'Transportasi hewan'=>[],
      'Mainan hewan'=>[],
      'Perlengkapan makan dan minum'=>[],
      'Pakaian hewan'=>[],
      'Perawatan gigi hewan'=>[],
      'Perawatan kutu dan parasit'=>[],
      'Perawatan mata dan telinga'=>[],
      'Perlengkapan burung'=>[],
      'Perlengkapan kelinci'=>[],
      'Perlengkapan hamster'=>[],
      'Dekorasi aquarium'=>[],
      'Perawatan air aquarium'=>[],
      'Pakan reptil'=>[],
    ];
    $mainIds=[];$q=$pdo->prepare('INSERT INTO categories(name,parent_id,sort_order) VALUES(?,NULL,?) ON DUPLICATE KEY UPDATE parent_id=NULL,sort_order=VALUES(sort_order)');
    foreach(array_keys($categoryTree) as $order=>$name){$q->execute([$name,$order+1]);$find=$pdo->prepare('SELECT id FROM categories WHERE name=?');$find->execute([$name]);$mainIds[$name]=(int)$find->fetchColumn();}
    // Pindahkan produk dari tiga kategori lama ke kategori hasil pemisahan sebelum menghapus kategori lama.
    $legacy=$pdo->query("SELECT id,name FROM categories WHERE name IN ('Pasir dan kebersihan','Vitamin dan perawatan','Kandang dan tempat tinggal')")->fetchAll();
    foreach($legacy as $oldCategory){$oldId=(int)$oldCategory['id'];if($oldCategory['name']==='Pasir dan kebersihan'){$pdo->prepare("UPDATE products SET category_id=CASE WHEN name LIKE 'Pasir %' THEN ? ELSE ? END WHERE category_id=?")->execute([$mainIds['Pasir'],$mainIds['Kebersihan'],$oldId]);}elseif($oldCategory['name']==='Vitamin dan perawatan'){$pdo->prepare("UPDATE products SET category_id=CASE WHEN name LIKE 'Shampoo %' OR name LIKE 'Pembersih %' THEN ? ELSE ? END WHERE category_id=?")->execute([$mainIds['Perawatan'],$mainIds['Vitamin'],$oldId]);}else{$pdo->prepare('UPDATE products SET category_id=? WHERE category_id=?')->execute([$mainIds['Kandang'],$oldId]);}$pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$oldId]);}
    $catRows=[];$mergeProducts=$pdo->prepare('UPDATE products SET category_id=? WHERE category_id=?');$findCategory=$pdo->prepare('SELECT id FROM categories WHERE name=?');$deleteCategory=$pdo->prepare('DELETE FROM categories WHERE id=?');
    foreach($categoryTree as $parent=>$children)foreach($children as $name){$catRows[$name]=$mainIds[$parent];$findCategory->execute([$name]);$oldId=(int)$findCategory->fetchColumn();if($oldId&&$oldId!==$mainIds[$parent]){$mergeProducts->execute([$mainIds[$parent],$oldId]);$deleteCategory->execute([$oldId]);}}

    // Shared, realistic product definitions; each shop selects a different assortment.
    $catalog=[
      ['Makanan kitten','Royal Canin Kitten 400 Gram',99000,18,'Nutrisi lengkap untuk anak kucing dalam kemasan 400 gram.','pack',400],
      ['Makanan kering kucing','Me-O Tuna Adult Cat 1,2 KG',74000,25,'Makanan kering rasa tuna untuk kucing dewasa.','pack',1200],
      ['Makanan basah kucing','Whiskas Wet Food Ocean Fish 85 Gram',9000,42,'Makanan basah ikan laut dalam kemasan pouch.','pouch',85],
      ['Snack kucing','Creamy Treats Chicken 4 x 15 Gram',18000,31,'Camilan lembut rasa ayam untuk kucing.','pack',60],
      ['Susu kucing','Susu Kitten Lactose Free 200 ML',25000,16,'Susu formula bebas laktosa untuk anak kucing.','botol',200],
      ['Pasir bentonite','Pasir Kucing Bentonite Lavender 10 Liter',85000,12,'Pasir gumpal dengan aroma lavender.','karung',7000],
      ['Pasir tofu','Pasir Kucing Tofu Green Tea 6 Liter',65000,15,'Pasir tofu ringan dengan aroma teh hijau.','karung',3000],
      ['Cat tree','Cat Tree Multifungsi 120 CM',650000,4,'Menara bermain dengan beberapa tingkat dan tempat istirahat.','unit',9500],
      ['Aksesoris kucing','Harness Kucing Adjustable',39000,22,'Harness lembut dengan tali pengaman yang dapat disesuaikan.','unit',180],
      ['Mainan hewan','Bola Mainan Kucing Interaktif',22000,27,'Bola ringan untuk aktivitas bermain di dalam rumah.','unit',70],
      ['Aksesoris kucing','Tas Carrier Kucing Ventilasi',245000,6,'Tas transportasi dengan ventilasi di beberapa sisi.','unit',1200],
      ['Sisir dan grooming','Sisir Grooming Kucing Anti Kusut',42000,13,'Sisir untuk merapikan bulu dan mengurangi kusut.','unit',120],
      ['Makanan kering anjing','Pedigree Adult Beef 1,5 KG',98000,21,'Pakan kering rasa sapi untuk anjing dewasa.','pack',1500],
      ['Makanan puppy','Dog Food Puppy Chicken 1 KG',69000,17,'Nutrisi pertumbuhan rasa ayam untuk anak anjing.','pack',1000],
      ['Makanan basah anjing','Dog Wet Food Beef 400 Gram',30000,19,'Makanan basah rasa sapi dalam kaleng 400 gram.','kaleng',400],
      ['Dental chew','Dental Chew Dog 3 Pieces',35000,24,'Chew untuk membantu aktivitas mengunyah anjing.','pack',180],
      ['Aksesoris anjing','Dog Leash Nylon 2 Meter',38000,20,'Tali jalan berbahan nilon dengan panjang dua meter.','unit',220],
      ['Aksesoris anjing','Harness Anjing Ukuran L',85000,11,'Harness anjing ukuran L dengan pengunci kuat.','unit',350],
      ['Mainan hewan','Bola Gigitan Anjing Tahan Lama',28000,18,'Bola mainan bertekstur untuk anjing.','unit',190],
      ['Shampoo hewan','Shampoo Anjing Anti Kutu 250 ML',62000,10,'Shampoo perawatan bulu dan kulit anjing.','botol',250],
      ['Voer burung','Voer Burung Harian 1 KG',42000,26,'Pakan harian untuk burung kicau.','pack',1000],
      ['Pakan kenari','Vitakraft Canary Food 500 Gram',34000,15,'Campuran pakan biji untuk burung kenari.','pack',500],
      ['Pakan lovebird','Biji Lovebird Premium 500 Gram',29000,19,'Campuran biji pilihan untuk lovebird.','pack',500],
      ['Millet','Millet Putih Bersih 500 Gram',23000,28,'Millet pilihan untuk pakan burung.','pack',500],
      ['Pelet ikan','Pelet Ikan Koi Premium 1 KG',58000,22,'Pakan koi untuk kebutuhan harian.','pack',1000],
      ['Pakan ikan cupang','Pakan Ikan Cupang Micro Pellet 100 ML',22000,32,'Pakan berukuran kecil untuk ikan cupang.','botol',100],
      ['Filter aquarium','Filter Aquarium Internal 5 Watt',85000,9,'Filter internal ringkas untuk aquarium kecil hingga sedang.','unit',450],
      ['Aquarium','Aquarium Mini 30 CM',250000,5,'Aquarium kaca ukuran 30 cm untuk ikan hias.','unit',6500],
      ['Tanaman aquarium','Tanaman Aquarium Anubias 10 CM',35000,12,'Tanaman air hidup untuk dekorasi aquarium.','pot',150],
      ['Vitamin hewan','Multivitamin Hewan 60 ML',55000,14,'Suplemen multivitamin untuk hewan peliharaan.','botol',60],
      ['Pet wipes','Pet Wipes Unscented 80 Lembar',28000,30,'Tisu lembut tanpa pewangi untuk kebersihan hewan.','pack',320],
      ['Gunting kuku','Nail Clipper Hewan Stainless',38000,12,'Pemotong kuku hewan dengan pegangan antiselip.','unit',100],
      ['Bedding hamster','Bedding Hamster Kayu 500 Gram',22000,23,'Alas kandang berbahan serutan kayu.','pack',500],
      ['Makanan hamster','Makanan Hamster Mix 500 Gram',35000,20,'Pakan campuran biji dan pelet untuk hamster.','pack',500],
      ['Makanan kelinci','Hay Kelinci Timothy 1 KG',49000,14,'Hay kering untuk pakan utama kelinci.','pack',1000],
      ['Makanan kelinci','Pelet Kelinci Junior 1 KG',39000,16,'Pelet harian untuk kelinci muda.','pack',1000],
      ['Kandang hewan','Kandang Lipat Hewan Medium',285000,5,'Kandang lipat portabel ukuran medium.','unit',7000],
      ['Makanan basah kucing','Kitten Pate Chicken 85 Gram',11000,35,'Pate ayam bertekstur lembut untuk anak kucing.','pouch',85],
      ['Makanan kucing','Paket Mix Cat Food Harian 1 KG',68000,18,'Paket kombinasi makanan kering dan basah untuk kebutuhan harian kucing.','paket',1000],
      ['Makanan anjing','Paket Dog Food Dewasa Chicken 1 KG',72000,16,'Pakan harian untuk anjing dewasa dengan rasa ayam.','paket',1000],
      ['Makanan burung','Pakan Racikan Burung Kicau 500 Gram',32000,22,'Campuran biji dan voer untuk pakan harian burung kicau.','pack',500],
      ['Makanan ikan','Artemia Kering Ikan Hias 50 Gram',27000,20,'Pakan artemia kering untuk ikan hias kecil.','pack',50],
      ['Aksesoris','Tempat Makan Stainless Hewan 500 ML',45000,12,'Tempat makan stainless serbaguna untuk kucing dan anjing.','unit',350],
      ['Kebersihan','Penghilang Bau Kandang Pet 250 ML',39000,14,'Cairan penghilang bau untuk area kandang dan litter box.','botol',250],
      ['Vitamin','Minyak Ikan Omega Pet 60 Kapsul',59000,12,'Suplemen minyak ikan untuk pelengkap nutrisi hewan.','botol',120],
      ['Kandang','Rumah Kucing Portable Fabric',195000,7,'Tempat istirahat kucing berbahan kain yang mudah dilipat.','unit',1600],
      ['Perlengkapan grooming','Handuk Microfiber Hewan 60 x 40 CM',35000,15,'Handuk microfiber untuk mengeringkan bulu setelah mandi.','unit',180],
      ['Perlengkapan aquarium','Pompa Aerator Mini Aquarium 2 Watt',48000,10,'Aerator mini untuk membantu sirkulasi udara dalam aquarium.','unit',300],
      ['Perlengkapan hewan kecil','Roda Putar Hamster 18 CM',52000,9,'Roda latihan ukuran 18 cm untuk hamster.','unit',400],
      ['Obat dan kesehatan hewan','Antiseptik Luka Luar Hewan 60 ML',28000,12,'Antiseptik untuk perawatan luar ringan; gunakan sesuai petunjuk label.','botol',60],
      ['Kebutuhan lainnya','Botol Minum Portable Hewan 350 ML',42000,13,'Botol minum praktis untuk perjalanan bersama hewan.','unit',350],
      ['Dog treats','Dog Treats Beef Jerky 100 Gram',39000,18,'Camilan daging sapi untuk anjing sebagai hadiah latihan.','pack',100],
      ['Perawatan kesehatan hewan','Salep Perawatan Kulit Hewan 15 Gram',32000,10,'Salep perawatan luar untuk kulit hewan; hentikan penggunaan bila terjadi iritasi.','tube',15],
      ['Kebutuhan umum','Scoop Serbaguna Pakan Hewan',12000,20,'Sendok takar serbaguna untuk pakan hewan peliharaan.','unit',80],
      ['Makanan kering kucing','Pro Plan Adult Cat Chicken 1 KG',138000,12,'Makanan kering ayam untuk kucing dewasa.','pack',1000],
      ['Dog treats','Biskuit Anjing Rasa Ayam 200 Gram',26000,20,'Biskuit renyah sebagai camilan dan hadiah latihan anjing.','pack',200],
      ['Aksesoris kucing','Kalung Kucing Breakaway Bell',32000,16,'Kalung kucing dengan pengunci lepas cepat dan lonceng kecil.','unit',45],
      ['Pasir tofu','Pasir Tofu Kucing Lavender 6 Liter',59000,14,'Pasir tofu dengan aroma lavender untuk litter box.','pack',2500],
      ['Makanan kering anjing','Dog Food Salmon Adult 2 KG',155000,10,'Pakan kering rasa salmon untuk anjing dewasa.','pack',2000],
      ['Aksesoris anjing','Collar Anjing Reflective Medium',42000,15,'Kalung anjing reflektif ukuran medium untuk aktivitas luar.','unit',120],
      ['Makanan kitten','Kitten Dry Food Chicken 800 Gram',79000,18,'Makanan kering ayam untuk anak kucing.','pack',800],
      ['Susu kucing','Susu Pengganti Induk Kitten 150 Gram',48000,12,'Susu formula untuk anak kucing sesuai petunjuk kemasan.','pack',150],
      ['Voer burung','Voer Murai Batu Premium 500 Gram',36000,18,'Voer harian untuk burung murai batu.','pack',500],
      ['Filter aquarium','Filter Spons Aquarium Corner',28000,14,'Filter spons sudut untuk aquarium ikan kecil.','unit',180],
      ['Makanan anjing','Pakan Anjing Grain Free Lamb 1 KG',119000,12,'Pakan anjing rasa domba tanpa gandum.','pack',1000],
      ['Aksesoris anjing','Jaket Anjing Waterproof Size M',89000,8,'Jaket ringan tahan percikan air untuk anjing ukuran M.','unit',260],
      ['Aksesoris','Harness Kucing Adjustable Mesh',68000,10,'Harness jaring yang dapat disesuaikan untuk kucing.','unit',160],
      ['Perlengkapan grooming','Sikat Grooming Double Side Pet',46000,11,'Sikat dua sisi untuk merapikan bulu hewan.','unit',140],
      ['Shampoo hewan','Shampoo Kucing Oatmeal 250 ML',54000,13,'Shampoo lembut oatmeal untuk perawatan bulu kucing.','botol',250],
      ['Vitamin hewan','Vitamin Bulu Kucing 30 ML',37000,16,'Suplemen cair untuk melengkapi perawatan bulu kucing.','botol',30],
      ['Bedding hamster','Bedding Kertas Hamster 500 Gram',31000,14,'Alas kandang berbahan kertas untuk hewan kecil.','pack',500],
      ['Aquarium','Aquarium Kaca 40 CM dengan Tutup',325000,5,'Aquarium kaca ukuran 40 cm dengan penutup.','unit',8500],
      ['Pakan kenari','Biji Kenari Canary Seed 500 Gram',39000,16,'Biji kenari pilihan untuk pakan burung.','pack',500],
      ['Makanan ikan','Pakan Ikan Hias Tropical Flakes 100 Gram',33000,20,'Pakan serpih untuk ikan hias air tawar.','pack',100],
      ['Perlengkapan reptil','Terrarium Reptil Kaca 30 CM',285000,5,'Terrarium kaca ringkas untuk reptil kecil.','unit',6000],
      ['Perlengkapan reptil','Lampu Pemanas Terrarium 25 Watt',125000,7,'Lampu pemanas untuk habitat reptil; gunakan dengan pengawasan dan sesuai panduan spesies.','unit',350],
      ['Transportasi hewan','Tas Carrier Hewan Kabin Medium',198000,8,'Tas carrier ventilasi untuk membawa kucing atau anjing kecil.','unit',1100],
      ['Transportasi hewan','Sabuk Pengaman Mobil untuk Anjing',65000,10,'Sabuk pengaman yang menghubungkan harness anjing ke pengait mobil.','unit',180],
      ['Makanan kering kucing','Makanan Kucing Salmon Adult 1 KG',89000,17,'Kibble rasa salmon untuk menu harian kucing dewasa.','pack',1000],
      ['Makanan basah kucing','Pouch Kucing Tuna Gravy 80 Gram',8500,35,'Makanan basah tuna dengan kuah dalam kemasan pouch.','pouch',80],
      ['Vitamin','Susu Kucing Kolostrum 150 Gram',52000,11,'Susu pelengkap nutrisi untuk kucing sesuai panduan kemasan.','pack',150],
      ['Aksesoris','Tempat Minum Kucing Otomatis 1,5 Liter',165000,7,'Dispenser air gravitasi untuk membantu menyediakan air minum kucing.','unit',900],
      ['Pasir','Pasir Zeolit Kucing Natural 10 KG',38000,15,'Pasir zeolit natural untuk kebutuhan litter box.','karung',10000],
      ['Kandang','Kasur Kucing Donat Plush 50 CM',135000,8,'Tempat tidur empuk berbentuk donat untuk kucing rumahan.','unit',650],
      ['Makanan anjing','Dry Food Adult Dog Lamb 3 KG',185000,9,'Pakan kering rasa domba untuk anjing dewasa.','pack',3000],
      ['Dog treats','Dental Stick Anjing 7 Batang',44000,16,'Stik kunyah untuk aktivitas mengunyah anjing.','pack',210],
      ['Aksesoris anjing','Tali Leash Retractable 5 Meter',112000,7,'Tali jalan tarik otomatis dengan panjang maksimal lima meter.','unit',350],
      ['Makanan kitten','Makanan Kitten Tuna 500 Gram',56000,19,'Pakan kering tuna untuk anak kucing.','pack',500],
      ['Makanan basah kucing','Kitten Wet Food Chicken 85 Gram',9500,28,'Makanan basah ayam dengan tekstur lembut untuk kitten.','pouch',85],
      ['Aksesoris kucing','Tongkat Bulu Kucing dengan Lonceng',18000,22,'Mainan tongkat dengan bulu dan lonceng kecil.','unit',90],
      ['Voer burung','Voer Kacer Harian 500 Gram',27000,18,'Voer harian untuk burung kacer.','pack',500],
      ['Pakan ikan cupang','Cacing Kering Ikan Cupang 20 Gram',19000,25,'Pakan cacing kering untuk variasi menu ikan cupang.','pack',20],
      ['Perlengkapan reptil','Alas Reptil Coconut Fiber 500 Gram',38000,10,'Serat kelapa untuk alas terrarium reptil.','pack',500],
      ['Makanan kering kucing','Grain Free Cat Food Duck 1 KG',142000,8,'Pakan kering bebas gandum rasa bebek untuk kucing dewasa.','pack',1000],
      ['Makanan kering anjing','Premium Dog Food Beef 2 KG',168000,10,'Pakan sapi premium untuk anjing dewasa.','pack',2000],
      ['Dog treats','Training Treats Anjing Salmon 100 Gram',33000,14,'Camilan ukuran kecil untuk hadiah latihan anjing.','pack',100],
      ['Aksesoris','Tempat Makan Keramik Hewan 400 ML',58000,9,'Mangkuk keramik untuk makanan atau air hewan.','unit',500],
      ['Transportasi hewan','Carrier Kucing Hardcase Cabin',265000,5,'Carrier hardcase berventilasi untuk perjalanan dengan kucing.','unit',1700],
      ['Perlengkapan grooming','Gunting Grooming Bulu Hewan 6 Inch',72000,8,'Gunting grooming stainless untuk merapikan bulu hewan.','unit',160],
      ['Vitamin','Suplemen Probiotik Hewan 30 Sachet',68000,10,'Suplemen probiotik dalam sachet untuk pelengkap perawatan hewan.','box',300],
      ['Perawatan','Pembersih Telinga Hewan 100 ML',42000,13,'Cairan pembersih telinga luar hewan; gunakan sesuai petunjuk label.','botol',100],
      ['Perlengkapan hewan kecil','Botol Minum Hamster 125 ML',24000,12,'Botol minum dengan pipa kecil untuk kandang hamster.','unit',100],
      ['Perlengkapan hewan kecil','Pelet Kelinci Dewasa 1 KG',36000,16,'Pelet harian untuk kelinci dewasa.','pack',1000],
      ['Perlengkapan aquarium','Lampu LED Aquarium 30 CM',95000,7,'Lampu LED hemat energi untuk aquarium ukuran kecil.','unit',280],
      ['Perlengkapan aquarium','Batu Aerasi Aquarium 2 Buah',12000,25,'Batu aerasi pengganti untuk selang pompa aquarium.','pack',40],
      ['Makanan burung','Pakan Parkit Mix Seed 500 Gram',31000,18,'Campuran biji untuk pakan harian burung parkit.','pack',500],
      ['Makanan ikan','Pakan Ikan Mas Daily Pellet 250 Gram',24000,22,'Pelet terapung untuk pakan harian ikan mas.','pack',250],
      ['Mainan hewan','Terowongan Lipat Kucing 50 CM',78000,8,'Terowongan kain lipat untuk tempat bermain dan bersembunyi kucing.','unit',500],
      ['Mainan hewan','Puzzle Feeder Anjing Interaktif',92000,7,'Mainan puzzle untuk stimulasi saat anjing mencari camilan.','unit',420],
      ['Perlengkapan makan dan minum','Dispenser Air Minum Hewan 2 Liter',89000,10,'Dispenser air gravitasi untuk kucing atau anjing kecil.','unit',900],
      ['Perlengkapan makan dan minum','Mangkuk Makan Anti Geser 700 ML',52000,12,'Mangkuk dengan alas antiselip untuk waktu makan hewan.','unit',350],
      ['Pakaian hewan','Kaos Anjing Katun Ukuran M',68000,9,'Kaos katun ringan untuk anjing ukuran medium.','unit',180],
      ['Pakaian hewan','Jas Hujan Kucing Ukuran S',79000,6,'Jas hujan ringan untuk kucing ukuran kecil.','unit',220],
      ['Perawatan gigi hewan','Sikat Gigi Jari Hewan 2 Buah',26000,15,'Sikat jari untuk membantu membersihkan gigi hewan.','pack',35],
      ['Perawatan gigi hewan','Dental Gel Hewan 50 Gram',49000,12,'Gel perawatan gigi hewan; gunakan sesuai petunjuk produk.','tube',50],
      ['Perawatan kutu dan parasit','Sisir Kutu Hewan Gigi Rapat',24000,14,'Sisir bergigi rapat untuk membantu memeriksa kutu pada bulu.','unit',90],
      ['Perawatan kutu dan parasit','Shampoo Kutu Kucing 200 ML',47000,10,'Shampoo untuk perawatan bulu kucing; ikuti petunjuk pada label.','botol',200],
      ['Perawatan mata dan telinga','Kapas Pembersih Mata Hewan 100 Lembar',22000,16,'Kapas lembut untuk membersihkan area luar sekitar mata.','pack',80],
      ['Perawatan mata dan telinga','Ear Wipes Hewan 50 Lembar',29000,13,'Tisu khusus untuk membersihkan bagian luar telinga hewan.','pack',120],
      ['Perlengkapan burung','Sangkar Burung Bulat Medium',185000,5,'Sangkar burung ukuran medium dengan tenggeran.','unit',2600],
      ['Perlengkapan burung','Tangkringan Kayu Burung 30 CM',18000,20,'Tangkringan kayu untuk kandang burung kecil dan sedang.','unit',100],
      ['Perlengkapan kelinci','Rumah Tidur Kelinci Kayu Kecil',118000,6,'Rumah persembunyian kayu untuk kelinci berukuran kecil.','unit',1300],
      ['Perlengkapan kelinci','Tempat Hay Kelinci Gantung',42000,11,'Tempat hay yang dapat digantung pada sisi kandang kelinci.','unit',250],
      ['Perlengkapan hamster','Rumah Hamster Kayu 15 CM',39000,10,'Rumah kecil sebagai tempat bersembunyi hamster di kandang.','unit',240],
      ['Perlengkapan hamster','Terowongan Hamster Modular 4 Bagian',46000,8,'Terowongan modular untuk memperkaya aktivitas hamster.','set',300],
      ['Dekorasi aquarium','Gua Dekorasi Aquarium Keramik',38000,10,'Dekorasi gua keramik sebagai tempat berlindung ikan.','unit',280],
      ['Dekorasi aquarium','Batu Hias Aquarium Natural 1 KG',25000,16,'Batu hias yang sudah dibersihkan untuk dekorasi aquarium.','pack',1000],
      ['Perawatan air aquarium','Water Conditioner Aquarium 100 ML',32000,13,'Kondisioner air aquarium; ikuti dosis pada label produk.','botol',100],
      ['Perawatan air aquarium','Test Strip Air Aquarium 25 Lembar',59000,9,'Strip untuk pemeriksaan dasar kualitas air aquarium.','pack',80],
      ['Pakan reptil','Pakan Kura-Kura Air Floating Pellet 250 Gram',45000,12,'Pelet terapung untuk pakan kura-kura air.','pack',250],
      ['Pakan reptil','Pakan Gecko Insect Mix 100 Gram',39000,10,'Pakan kering campuran untuk gecko; sesuaikan dengan jenis reptil.','pack',100],
    ];
    $assortments=[
      [0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,26,27,28,29,30,31,36,37,32,33,34,35,54,55,77,78,79,107,109,111],
      [0,1,2,3,4,5,6,7,8,9,10,11,30,31,37,29,32,36,56,57,80,81,82,108,110],
      [12,13,14,15,16,17,18,19,0,1,2,3,4,29,30,31,36,7,8,9,10,11,5,6,37,58,59,83,84,85,112,113,115],
      [0,2,3,4,5,6,8,9,10,11,30,37,60,61,86,87,88,114,116],
      array_merge(range(0,37),range(38,53),[62,63,74,75,89,90,91,117,119,121]),
      [12,13,14,15,16,17,18,19,29,30,31,36,3,1,0,64,65,92,93,94,118,120],
      [7,8,9,10,11,16,17,18,27,26,28,31,30,36,32,33,34,35,0,1,2,3,4,5,6,12,13,15,66,67,95,96,97,122,123,125],
      [29,30,19,31,11,4,15,20,25,3,68,69,98,99,100,124,126],
      [24,25,26,27,28,32,33,34,35,36,21,20,22,23,29,30,31,0,1,2,5,6,70,71,101,102,103,127,129],
      [20,21,22,23,24,25,0,1,2,3,4,5,6,12,13,29,30,32,33,34,35,26,27,28,9,10,11,31,36,37,72,73,76,77,104,105,106,128,130],
      [0,1,2,3,4,5,6,7,8,9,10,11,37,54,56,60,61,78,79,80,81,82,83,87,88,89,107,109,112,113,115,116],
      [12,13,14,15,16,17,18,19,39,51,55,58,59,64,65,84,85,86,93,94,95,96,108,111,113,114,118],
      [20,21,22,23,40,62,72,90,105,119,120,3,50,53,27,36],
      [24,25,26,27,28,41,47,63,71,73,103,104,125,126,127,128],
      [32,33,34,35,48,70,101,102,121,122,123,124,36,45,50],
      [74,75,92,129,130,36,47,50,53,76,77,107,109,125,126],
    ];
    $productsByShop=[];$upsertProduct=$pdo->prepare('INSERT INTO products(petshop_id,category_id,name,description,price,stock,unit,weight_grams,image_url,active) VALUES(?,?,?,?,?,?,?,?,?,1) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id),description=VALUES(description),price=VALUES(price),stock=VALUES(stock),unit=VALUES(unit),weight_grams=VALUES(weight_grams),image_url=VALUES(image_url),active=1');
    foreach($shops as $si=>$shop){foreach($assortments[$si] as $pi){[$category,$name,$basePrice,$baseStock,$description,$unit,$weight]=$catalog[$pi];$catId=(int)($catRows[$category]??$mainIds[$category]??0);$variation=[0.96,1.00,1.04,1.08,0.99,1.03,0.97,1.06,0.95,1.02,1.01,1.05,0.98,1.07,0.94,1.06][$si];$price=(int)(round(($basePrice*$variation)/500)*500);$stock=max(0,$baseStock+(($si*7+$pi*3)%13)-6);$image='assets/product-placeholder.svg';$upsertProduct->execute([$shopIds[$si],$catId,$name,$description,$price,$stock,$unit,$weight,$image]);$q=$pdo->prepare('SELECT id FROM products WHERE petshop_id=? AND name=?');$q->execute([$shopIds[$si],$name]);$productId=(int)$q->fetchColumn();$productsByShop[$si][$pi]=['id'=>$productId,'name'=>$name,'price'=>$price,'image'=>$image];$pdo->prepare('INSERT INTO product_images(product_id,image_url,sort_order) SELECT ?,?,1 WHERE NOT EXISTS(SELECT 1 FROM product_images WHERE product_id=? AND image_url=?)')->execute([$productId,$image,$productId,$image]);}}

    $statuses=[['completed','paid'],['completed','paid'],['processing','paid'],['waiting','pending_verification'],['cancelled','failed']];
    for($i=0;$i<20;$i++){ $ci=$i%10;$si=($i*3+$ci+intdiv($i,10)*5)%10;$shopProductIndexes=$assortments[$si];$pi=$shopProductIndexes[$i%count($shopProductIndexes)];$product=$productsByShop[$si][$pi];$qty=1+($i%2);$total=$product['price']*$qty;$orderNo='PMDEMO'.str_pad((string)($i+1),6,'0',STR_PAD_LEFT);[$orderStatus,$paymentStatus]=$statuses[$i%count($statuses)];$days=($i%25)+1;$created=date('Y-m-d H:i:s',time()-$days*86400);
      $q=$pdo->prepare('INSERT INTO orders(order_no,customer_id,petshop_id,recipient,phone,address,lat,lng,note,fulfillment,payment_method,payment_status,status,total,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE customer_id=VALUES(customer_id),petshop_id=VALUES(petshop_id),recipient=VALUES(recipient),phone=VALUES(phone),address=VALUES(address),total=VALUES(total),payment_status=VALUES(payment_status),status=VALUES(status)');$q->execute([$orderNo,$customerIds[$ci],$shopIds[$si],$customerNames[$ci],'081280000'.str_pad((string)($ci+1),3,'0',STR_PAD_LEFT),$customerAddresses[$ci],-2.98+($ci*.003),104.73+($ci*.004),'Pesanan demonstrasi PetMart.',$i%2?'delivery':'pickup',$i%3?'bank':'qris',$paymentStatus,$orderStatus,$total,$created]);$q=$pdo->prepare('SELECT id FROM orders WHERE order_no=?');$q->execute([$orderNo]);$orderId=(int)$q->fetchColumn();$pdo->prepare('DELETE FROM order_items WHERE order_id=?')->execute([$orderId]);$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,quantity,unit_price) VALUES(?,?,?,?,?)')->execute([$orderId,$product['id'],$product['name'],$qty,$product['price']]);$payStatus=$paymentStatus==='paid'?'paid':($paymentStatus==='failed'?'failed':'pending');$pdo->prepare('INSERT INTO payments(order_id,provider,amount,status) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount),status=VALUES(status)')->execute([$orderId,'demo',$total,$payStatus]);$commission=($paymentStatus==='paid'&&$orderStatus!=='cancelled')?round($total*.10,2):0;$pdo->prepare('INSERT INTO commissions(order_id,rate,amount) VALUES(?,?,?) ON DUPLICATE KEY UPDATE rate=VALUES(rate),amount=VALUES(amount)')->execute([$orderId,10.00,$commission]);$pdo->prepare('INSERT INTO transaction_histories(order_id,actor_id,to_status,note) SELECT ?,NULL,?,\'Data demonstrasi\' WHERE NOT EXISTS(SELECT 1 FROM transaction_histories WHERE order_id=? AND note=\'Data demonstrasi\')')->execute([$orderId,$orderStatus,$orderId]);if($orderStatus==='completed')$pdo->prepare('INSERT INTO reviews(order_id,customer_id,petshop_id,rating,body) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),body=VALUES(body)')->execute([$orderId,$customerIds[$ci],$shopIds[$si],4+($i%2),'Pelayanan ramah dan produk sesuai.']);
    }
    $legacyNames=['Whiskas Adult 1.2 kg','Royal Canin Indoor 2 kg','Dog Food Premium 1 kg','Pedigree Adult 1.5 kg','Biji Kenari Pilihan 500 g','Pelet Ikan Hias 250 g','Vitamin Hewan Multivitamin','Salep Perawatan Kulit Hewan','Pasir Kucing Bentonite 5 L','Kalung Hewan Adjustable','Kandang Lipat Hewan Medium','Sisir Grooming Premium'];
    $legacySuffix=['Paw','Meow','Happy','Kitty','PetZone','Doggy','Paws','Animal','Pet','Rumah'];
    $deactivateLegacy=$pdo->prepare('UPDATE products SET active=0 WHERE petshop_id=? AND name=? AND image_url=\'assets/product-placeholder.svg\'');
    $deleteLegacy=$pdo->prepare('DELETE FROM products WHERE petshop_id=? AND name=? AND image_url=\'assets/product-placeholder.svg\' AND NOT EXISTS(SELECT 1 FROM order_items WHERE product_id=products.id) AND NOT EXISTS(SELECT 1 FROM cart_items WHERE product_id=products.id)');
    foreach(array_slice($shops,0,10) as $si=>$shop)foreach($legacyNames as $oldName){$legacyProduct=$oldName.' - '.$legacySuffix[$si];$deactivateLegacy->execute([$shopIds[$si],$legacyProduct]);$deleteLegacy->execute([$shopIds[$si],$legacyProduct]);}
    $totalCatalogProducts=array_sum(array_map('count',$assortments));$pdo->commit();fwrite(STDOUT,"Demo data siap: 2 admin, 16 petshop, 10 pelanggan, {$totalCatalogProducts} produk dengan jumlah dan katalog berbeda, 20 pesanan. Password telah disimpan dengan hash.\n");
    fwrite(STDOUT,"Admin: admin1@petmart.test / Admin@12345, admin2@petmart.test / Admin@12345\nMitra: akun @petmart.test / Mitra@12345\nPelanggan: akun @petmart.test / Pelanggan@12345\n");
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Seeder gagal: ".$e->getMessage()."\n");exit(1);}
