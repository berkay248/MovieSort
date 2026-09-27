<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['message', 'notification', 'activity', 'review', 'list_detail', 'block', 'follow', 'list', 'content', 'user'] as $table) {
    $pdo->exec("DELETE FROM `$table`");
}
$pdo->exec('ALTER TABLE `user` AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE `content` AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE `list` AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE `review` AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE `follow` AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE `message` AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE `notification` AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE `activity` AUTO_INCREMENT = 1');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

function days_ago(int $days, int $hour = 12): string
{
    return date('Y-m-d H:i:s', time() - $days * 86400 - (12 - min(23, max(0, $hour))) * 3600);
}

$contents = [
    ['Esaretin Bedeli', 'movie', 'Dram', 1994, 'Zengin bir bankacı olan Andy Dufresne, işlemediği bir cinayetle suçlanır ve ömür boyu hapse mahkum edilir. Yıllar boyunca umudunu asla kaybetmez ve hapishanedeki hayatı herkesi şaşırtacak şekilde değiştirir.', 'esaretin-bedeli'],
    ['Inception', 'movie', 'Bilim Kurgu', 2010, 'Bir hırsız olan Dom Cobb, rüyalara girip insanların en gizli sırlarını çalma yeteneğine sahiptir. Son işi ise rüya içinde rüya kurarak bir fikri yerleştirmektir.', 'inception'],
    ['Dövüş Kulübü', 'movie', 'Gerilim', 1999, 'Hayatından sıkılmış bir ofis çalışanı, gizemli ve karizmatik Tyler Durden ile tanışır. Birlikte yeraltında bir dövüş kulübü kurarlar ve işler kontrolden çıkar.', 'dovus-kulubu'],
    ['Yüzüklerin Efendisi: Kralın Dönüşü', 'movie', 'Fantezi', 2003, 'Frodo ve Sam, yüzüğü yok etmek için yolculuklarına devam ederken, Aragorn hak ettiği tahtı geri almak için savaşa hazırlanır. Orta Dünya\'nın kaderi belirlenir.', 'lotr-kralin-donusu'],
    ['Forrest Gump', 'movie', 'Dram', 1994, 'Düşük zekalı ama iyi kalpli Forrest Gump, 20. yüzyılın en önemli olaylarına tanık olur ve beklenmedik şekilde birçok alanda başarıya ulaşır. Her zaman tek aşkı Jenny\'yi düşünür.', 'forrest-gump'],
    ['Interstellar', 'movie', 'Bilim Kurgu', 2014, 'Dünya yaşanmaz hale gelmiştir. Eski bir pilot olan Cooper, insanlığı kurtarmak için bir solucan deliğinden geçerek yeni gezegenler aramaya çıkar. Zaman ve mekan kavramları alt üst olur.', 'interstellar'],
    ['Breaking Bad', 'series', 'Dram', 2008, 'Kanser teşhisi konan kimya öğretmeni Walter White, ailesinin geleceğini güvence altına almak için eski öğrencisiyle birlikte metamfetamin üretmeye başlar. Yavaş yavaş karanlık bir suç imparatorluğuna dönüşür.', 'breaking-bad'],
    ['Game of Thrones', 'series', 'Fantezi', 2011, 'Yedi krallıkta taht mücadelesi tüm hızıyla sürer. Hanedanlar, entrikalar ve ejderhaların gölgesinde Westeros\'un kaderi belirlenmeye çalışılır.', 'game-of-thrones'],
    ['Stranger Things', 'series', 'Bilim Kurgu', 2016, 'Küçük bir kasabada kaybolan genç bir çocuk, arkadaşlarını onu bulmak için doğaüstü olaylarla dolu gizli bir labaratuvarı keşfetmeye sürükler.', 'stranger-things'],
    ['Chernobyl', 'series', 'Dram', 2019, 'Çernobil nükleer faciasının ardından yaşananlar, dönemin Sovyetler Birliği\'nde cesur insanların verdikleri fedakarlıkları ve yalanların bedelini anlatır.', 'chernobyl'],
    ['Dark', 'series', 'Bilim Kurgu', 2017, 'Almanya\'nın karanlık bir kasabasında kaybolan çocuklar, dört ailenin geçmişini ve geleceğini birbirine bağlayan gizli bir zaman yolculuğu ağını ortaya çıkarır.', 'dark'],
    ['Death Note', 'anime', 'Gerilim', 2006, 'Üstün zekalı lise öğrencisi Light Yagami, adını yazdığı kişilerin ölümüne neden olan doğaüstü bir defter bulur. Dünyayı kötülüklerden temizlemeye çalışırken dedektif L ile amansız bir satranç oyununa başlar.', 'death-note'],
    ['Attack on Titan', 'anime', 'Aksiyon', 2013, 'Dev insanlar (Titanlar) karşısında hayatta kalmaya çalışan insanlık, devasa duvarların arkasına sığınmıştır. Eren Yeager ve arkadaşları, Titanların gizemiyle savaşmaya başlar.', 'attack-on-titan'],
    ['Fullmetal Alchemist: Brotherhood', 'anime', 'Fantezi', 2009, 'Kardeşler Edward ve Alphonse Elric, annelerini diriltmeye çalışırken yaptıkları simya hatası sonucunda bedellerini kaybederler. Felsefe taşını bulmak için tehlikeli bir yolculuğa çıkarlar.', 'fma-brotherhood'],
    ['One Punch Man', 'anime', 'Komedi', 2015, 'Bir yumrukla her düşmanını yenebilen Saitama, sıkıcı bir kahramanlık hayatı sürer. Gücünün zirvesindeyken bile anlamlı bir meydan okuma arar.', 'one-punch-man'],
    ['Spirited Away', 'anime', 'Fantezi', 2001, 'Küçük Chihiro, ailesiyle birlikte taşınırken gizemli bir dünyaya kapılır ve bir hamamda çalışmak zorunda kalır. Orada iyi kalbiyle farklı bir dünyadan arkadaşlıklar kurar.', 'spirited-away'],
];

$contentStmt = $pdo->prepare(
    'INSERT INTO content (title, type, genre, release_year, summary, cover_image) VALUES (?, ?, ?, ?, ?, ?)'
);
$contentIds = [];
foreach ($contents as $c) {
    $contentStmt->execute([$c[0], $c[1], $c[2], $c[3], $c[4], $c[5]]);
    $contentIds[$c[0]] = (int)$pdo->lastInsertId();
}

$users = [
    ['Gizem', 'Yılmaz', 'gizem@example.com', 'gizem', 40],
    ['Kerem', 'Aksoy', 'kerem@example.com', 'kerem', 60],
    ['Melis', 'Aydın', 'melis@example.com', 'melis', 30],
    ['Berk', 'Demir', 'berk@example.com', 'berk', 15],
];
$userStmt = $pdo->prepare(
    'INSERT INTO user (user_name, user_surname, email, password, profile_photo, registration_date)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$userIds = [];
foreach ($users as $id => $u) {
    $userStmt->execute([$u[0], $u[1], $u[2], password_hash('123456', PASSWORD_DEFAULT), 'avatar' . ($id + 1), days_ago($u[4], 14)]);
    $userIds[$u[2]] = (int)$pdo->lastInsertId();
}

$gizem = $userIds['gizem@example.com'];
$kerem = $userIds['kerem@example.com'];
$melis = $userIds['melis@example.com'];
$berk = $userIds['berk@example.com'];

/* Varsayılan yönetici (admin) hesabı */
$adminStmt = $pdo->prepare(
    'INSERT INTO user (user_name, user_surname, email, password, profile_photo, registration_date, is_admin)
     VALUES (?, ?, ?, ?, ?, NOW(), 1)'
);
$adminStmt->execute(['Admin', 'Yetkili', 'admin@mysort.com', password_hash('admin123', PASSWORD_DEFAULT), 'avatar6']);

function insert_list(PDO $pdo, int $ownerId, string $name, string $privacy, array $ordered): int
{
    $stmt = $pdo->prepare('INSERT INTO list (user_id, list_name, privacy_status) VALUES (?, ?, ?)');
    $stmt->execute([$ownerId, $name, $privacy]);
    $listId = (int)$pdo->lastInsertId();
    save_list_items($pdo, $listId, $ordered);
    return $listId;
}

function save_list_items(PDO $pdo, int $listId, array $ordered): void
{
    $pdo->prepare('DELETE FROM list_detail WHERE list_id = ?')->execute([$listId]);
    $ins = $pdo->prepare('INSERT INTO list_detail (list_id, content_id, rank_number) VALUES (?, ?, ?)');
    $rank = 1;
    foreach ($ordered as $cid) {
        $ins->execute([$listId, $cid, $rank++]);
    }
}

$lists = [
    [$kerem, 'Bilim Kurgu Şaheserleri', 'public', ['Inception', 'Interstellar', 'Dark', 'Stranger Things', 'Attack on Titan']],
    [$gizem, 'İzlediğim Animeler', 'public', ['Spirited Away', 'Death Note', 'Fullmetal Alchemist: Brotherhood', 'One Punch Man']],
    [$melis, 'Dizi Favorilerim', 'private', ['Breaking Bad', 'Chernobyl', 'Dark', 'Game of Thrones']],
];
$listIds = [];
foreach ($lists as $i => $l) {
    $listIds[$i] = insert_list($pdo, $l[0], $l[1], $l[2], array_map(fn($t) => $contentIds[$t], $l[3]));
}

$reviews = [
    [$kerem, 'Inception', 10, 'Başyapıt niteliğinde. Rüya katmanları fikri ve görsel anlatım kusursuz. Nolan\'ın en iyi işi.'],
    [$kerem, 'Dark', 9, 'Zaman yolculuğuna farklı bir bakış açısı. Hikaye karanlık ve derin, her bölümü düşündürüyor.'],
    [$kerem, 'Breaking Bad', 10, 'Karakter dönüşümü inanılmaz. Walter White\'ın hikayesi televizyon tarihinin en iyilerinden.'],
    [$kerem, 'Attack on Titan', 9, 'Animelerin baş tacı. Aksiyon, drama ve gizem bir arada. Eren karakteri efsane.'],
    [$kerem, 'Stranger Things', 8, '80\'ler nostaljisi ve bilim kurgu bir arada. Karakterler çok sevimli.'],
    [$gizem, 'Spirited Away', 10, 'Hayao Miyazaki\'nin başyapıtı. Çocukluğumuzun en güzel animasyonu, her izleyişte yeni bir şey keşfediyorum.'],
    [$gizem, 'Death Note', 9, 'Zekice kurgulanmış bir satranç oyunu. Light ve L arasındaki zekayı seyretmek büyüleyici.'],
    [$gizem, 'Inception', 8, 'Karmaşık ama etkileyici. İkinci izleyişte daha da iyi.'],
    [$gizem, 'Fullmetal Alchemist: Brotherhood', 10, 'Hikaye anlatımının zirvesi. Her karakterin bir amacı ve hayatı var.'],
    [$melis, 'Breaking Bad', 10, 'Bu diziyi anlatacak kelime bulamıyorum. Her sahnesi farklı bir sanat eseri.'],
    [$melis, 'Chernobyl', 9, 'Gerçek olayları bu kadar etkileyici ve gerçekçi anlatabilmek büyük başarı.'],
    [$melis, 'Dark', 8, 'Karmaşık ama ödüllendirici. Sezon sonlarında her şey yerine oturuyor.'],
    [$melis, 'Game of Thrones', 8, 'İlk sezonları mükemmel. Sonlara doğru biraz sönük kaldı ama yine de efsane bir dizi.'],
    [$melis, 'Inception', 9, 'Müthiş bir deneyim. Rüya içinde rüya konsepti çok yaratıcı.'],
    [$berk, 'Dövüş Kulübü', 9, 'İlk kural: Dövüş Kulübü hakkında konuşmak yasaktır. İkinci kural: Dövüş Kulübü hakkında konuşmak yasaktır.'],
    [$berk, 'Forrest Gump', 8, 'Hayatın içinden, iç ısıtan bir hikaye. Tom Hanks bu rolde muhteşem.'],
    [$berk, 'Interstellar', 8, 'Uzay ve zaman kavramları üzerine düşündüren bir başyapıt.'],
    [$berk, 'One Punch Man', 7, 'Komediyi süper kahraman konseptiyle birleştiren eğlenceli bir anime.'],
];

$reviewStmt = $pdo->prepare(
    'INSERT INTO review (user_id, content_id, rating, review_text, created_at) VALUES (?, ?, ?, ?, ?)'
);
$reviewDates = [12, 9, 6, 3, 1];
$i = 0;
foreach ($reviews as $rv) {
    $reviewStmt->execute([$rv[0], $contentIds[$rv[1]], $rv[2], $rv[3], days_ago($reviewDates[$i % 5], 20)]);
    $revId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO activity (user_id, action_type, content_id, date) VALUES (?, "review", ?, ?)')
        ->execute([$rv[0], $contentIds[$rv[1]], days_ago($reviewDates[$i % 5], 20)]);
    $i++;
}

$followStmt = $pdo->prepare(
    'INSERT INTO follow (follower_id, followed_id, status, date) VALUES (?, ?, ?, ?)'
);
$followStmt->execute([$gizem, $kerem, 'approved', days_ago(20, 10)]);
$followStmt->execute([$kerem, $gizem, 'approved', days_ago(18, 10)]);
$followStmt->execute([$melis, $gizem, 'pending', days_ago(5, 16)]);
$followStmt->execute([$berk, $melis, 'pending', days_ago(2, 18)]);

$notifStmt = $pdo->prepare(
    'INSERT INTO notification (recipient_id, sender_id, notification_type, read_status, date) VALUES (?, ?, ?, ?, ?)'
);
$notifStmt->execute([$kerem, $gizem, 'follow_request', 0, days_ago(20, 10)]);
$notifStmt->execute([$gizem, $kerem, 'follow_request', 1, days_ago(18, 10)]);
$notifStmt->execute([$gizem, $melis, 'follow_request', 0, days_ago(5, 16)]);
$notifStmt->execute([$melis, $berk, 'follow_request', 0, days_ago(2, 18)]);
$notifStmt->execute([$gizem, $kerem, 'review', 0, days_ago(12, 20)]);

$msgStmt = $pdo->prepare(
    'INSERT INTO message (sender_id, receiver_id, message_text, sent_at, read_status) VALUES (?, ?, ?, ?, ?)'
);
$msgStmt->execute([$gizem, $kerem, 'Merhaba Kerem! Bilim kurgu listen harika, hepsini takip edeceğim.', days_ago(10, 15), 1]);
$msgStmt->execute([$kerem, $gizem, 'Teşekkürler Gizem! Senin anime listeni de inceledim, Death Note favorim oldu.', days_ago(9, 13), 0]);
$msgStmt->execute([$melis, $gizem, 'Merhaba! Anime önerilerin için teşekkürler, Death Note\'u izledim ve çok sevdim.', days_ago(3, 19), 1]);

$listItemStmt = $pdo->prepare(
    'INSERT INTO activity (user_id, action_type, content_id, date) VALUES (?, "list_item_add", ?, ?)'
);
$listItemStmt->execute([$kerem, $contentIds['Inception'], days_ago(14, 15)]);
$listItemStmt->execute([$gizem, $contentIds['Spirited Away'], days_ago(13, 15)]);
$listItemStmt->execute([$melis, $contentIds['Breaking Bad'], days_ago(7, 15)]);

echo "Toplam kullanıcı: " . $pdo->query('SELECT COUNT(*) FROM user')->fetchColumn() . "\n";
echo "Toplam içerik: " . $pdo->query('SELECT COUNT(*) FROM content')->fetchColumn() . "\n";
echo "Toplam liste: " . $pdo->query('SELECT COUNT(*) FROM list')->fetchColumn() . "\n";
echo "Seed tamamlandı.\n";