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
    [1, 'Esaretin Bedeli', 'movie', 'Dram', 1994, 'Zengin bir bankacı olan Andy Dufresne, işlemediği bir cinayetle suçlanır ve ömür boyu hapse mahkum edilir. Yıllar boyunca umudunu asla kaybetmez ve hapishanedeki hayatı herkesi şaşırtacak şekilde değiştirir.', 'esaretin-bedeli', '/MySort/frontend/img/posters/esaretin-bedeli-1.jpg'],
    [2, 'Inception', 'movie', 'Bilim Kurgu', 2010, 'Bir hırsız olan Dom Cobb, rüyalara girip insanların en gizli sırlarını çalma yeteneğine sahiptir. Son işi ise rüya içinde rüya kurarak bir fikri yerleştirmektir.', 'inception', '/MySort/frontend/img/posters/inception-2.jpg'],
    [3, 'Dövüş Kulübü', 'movie', 'Gerilim', 1999, 'Hayatından sıkılmış bir ofis çalışanı, gizemli ve karizmatik Tyler Durden ile tanışır. Birlikte yeraltında bir dövüş kulübü kurarlar ve işler kontrolden çıkar.', 'dovus-kulubu', '/MySort/frontend/img/posters/dovus-kulubu-3.jpg'],
    [4, 'Yüzüklerin Efendisi: Kralın Dönüşü', 'movie', 'Fantezi', 2003, 'Frodo ve Sam, yüzüğü yok etmek için yolculuklarına devam ederken, Aragorn hak ettiği tahtı geri almak için savaşa hazırlanır. Orta Dünya\'nın kaderi belirlenir.', 'lotr-kralin-donusu', '/MySort/frontend/img/posters/yuzuklerin-efendisi-kralin-donusu-4.jpg'],
    [5, 'Forrest Gump', 'movie', 'Dram', 1994, 'Düşük zekalı ama iyi kalpli Forrest Gump, 20. yüzyılın en önemli olaylarına tanık olur ve beklenmedik şekilde birçok alanda başarıya ulaşır. Her zaman tek aşkı Jenny\'yi düşünür.', 'forrest-gump', '/MySort/frontend/img/posters/forrest-gump-5.jpg'],
    [6, 'Interstellar', 'movie', 'Bilim Kurgu', 2014, 'Dünya yaşanmaz hale gelmiştir. Eski bir pilot olan Cooper, insanlığı kurtarmak için bir solucan deliğinden geçerek yeni gezegenler aramaya çıkar. Zaman ve mekan kavramları alt üst olur.', 'interstellar', '/MySort/frontend/img/posters/interstellar-6.jpg'],
    [7, 'Breaking Bad', 'series', 'Dram', 2008, 'Kanser teşhisi konan kimya öğretmeni Walter White, ailesinin geleceğini güvence altına almak için eski öğrencisiyle birlikte metamfetamin üretmeye başlar. Yavaş yavaş karanlık bir suç imparatorluğuna dönüşür.', 'breaking-bad', '/MySort/frontend/img/posters/breaking-bad-7.jpg'],
    [8, 'Game of Thrones', 'series', 'Fantezi', 2011, 'Yedi krallıkta taht mücadelesi tüm hızıyla sürer. Hanedanlar, entrikalar ve ejderhaların gölgesinde Westeros\'un kaderi belirlenmeye çalışılır.', 'game-of-thrones', '/MySort/frontend/img/posters/game-of-thrones-8.jpg'],
    [9, 'Stranger Things', 'series', 'Bilim Kurgu', 2016, 'Küçük bir kasabada kaybolan genç bir çocuk, arkadaşlarını onu bulmak için doğaüstü olaylarla dolu gizli bir labaratuvarı keşfetmeye sürükler.', 'stranger-things', '/MySort/frontend/img/posters/stranger-things-9.jpg'],
    [10, 'Chernobyl', 'series', 'Dram', 2019, 'Çernobil nükleer faciasının ardından yaşananlar, dönemin Sovyetler Birliği\'nde cesur insanların verdikleri fedakarlıkları ve yalanların bedelini anlatır.', 'chernobyl', '/MySort/frontend/img/posters/chernobyl-10.jpg'],
    [11, 'Dark', 'series', 'Bilim Kurgu', 2017, 'Almanya\'nın karanlık bir kasabasında kaybolan çocuklar, dört ailenin geçmişini ve geleceğini birbirine bağlayan gizli bir zaman yolculuğu ağını ortaya çıkarır.', 'dark', '/MySort/frontend/img/posters/dark-11.jpg'],
    [12, 'Death Note', 'anime', 'Gerilim', 2006, 'Üstün zekalı lise öğrencisi Light Yagami, adını yazdığı kişilerin ölümüne neden olan doğaüstü bir defter bulur. Dünyayı kötülüklerden temizlemeye çalışırken dedektif L ile amansız bir satranç oyununa başlar.', 'death-note', '/MySort/frontend/img/posters/death-note-12.jpg'],
    [13, 'Attack on Titan', 'anime', 'Aksiyon', 2013, 'Dev insanlar (Titanlar) karşısında hayatta kalmaya çalışan insanlık, devasa duvarların arkasına sığınmıştır. Eren Yeager ve arkadaşları, Titanların gizemiyle savaşmaya başlar.', 'attack-on-titan', '/MySort/frontend/img/posters/attack-on-titan-13.jpg'],
    [14, 'Fullmetal Alchemist: Brotherhood', 'anime', 'Fantezi', 2009, 'Kardeşler Edward ve Alphonse Elric, annelerini diriltmeye çalışırken yaptıkları simya hatası sonucunda bedellerini kaybederler. Felsefe taşını bulmak için tehlikeli bir yolculuğa çıkarlar.', 'fma-brotherhood', '/MySort/frontend/img/posters/fullmetal-alchemist-brotherhood-14.jpg'],
    [15, 'One Punch Man', 'anime', 'Komedi', 2015, 'Bir yumrukla her düşmanını yenebilen Saitama, sıkıcı bir kahramanlık hayatı sürer. Gücünün zirvesindeyken bile anlamlı bir meydan okuma arar.', 'one-punch-man', '/MySort/frontend/img/posters/one-punch-man-15.jpg'],
    [16, 'Spirited Away', 'anime', 'Fantezi', 2001, 'Küçük Chihiro, ailesiyle birlikte taşınırken gizemli bir dünyaya kapılır ve bir hamamda çalışmak zorunda kalır. Orada iyi kalbiyle farklı bir dünyadan arkadaşlıklar kurar.', 'spirited-away', '/MySort/frontend/img/posters/spirited-away-16.jpg'],
    [18, 'Demon Slayer (Kimetsu no Yaiba)', 'anime', 'Aksiyon, Fantezi, Dram', 2019, 'Ailesi bir iblis tarafından öldürülen Tanjiro, iblise dönüşen kız kardeşi Nezuko\'yu tekrar insana çevirmek ve ailesinin intikamını almak için iblis avcısı olur.', 'demon-slayer-kimetsu-no-yaiba', '/MySort/frontend/img/posters/demon-slayer-kimetsu-no-yaiba-18.jpg'],
    [19, 'The Godfather', 'movie', 'Suç', 1972, 'New York\'un güçlü İtalyan mafya ailesi Corleone\'lerin reisi Vito Corleone, yeraltı dünyasındaki dengeler değişirken imparatorluğunu korumaya çalışır. Aileden uzak durmak isteyen en küçük oğlu Michael, kendisini acımasız bir güç savaşının merkezinde bulur.', 'the-godfather', '/MySort/frontend/img/posters/the-godfather-19.jpg'],
    [20, 'The Godfather Part II', 'movie', 'Suç', 1974, 'Aile işlerinin başına geçen Michael Corleone, imparatorluğunu genişletmeye çalışırken hem dış düşmanlarla hem de kendi vicdanıyla yüzleşir. Paralel anlatımda ise genç Vito Corleone\'nin Sicilya\'dan Amerika\'ya uzanan yükselişi gözler önüne serilir.', 'the-godfather-part-ii', '/MySort/frontend/img/posters/the-godfather-part-ii-20.jpg'],
    [21, 'The Dark Knight', 'movie', 'Aksiyon', 2008, 'Batman, Komiser Gordon ve savcı Harvey Dent, Gotham şehrindeki organize suçu bitirmek için güçlerini birleştirir. Ancak kendisini Joker olarak tanıtan kaotik bir suç dehasının ortaya çıkması, tüm şehri ve kahramanların sınırlarını altüst eder.', 'the-dark-knight', '/MySort/frontend/img/posters/the-dark-knight-21.jpg'],
    [22, '12 Angry Men', 'movie', 'Dram', 1957, 'Babasını öldürmekle suçlanan genç bir sanığın kaderi, on iki kişilik bir jürinin elindedir. On bir üye suçlu oyu verirken tek bir jüri üyesinin kuşkuları, kapalı bir odada önyargılarla dolu hararetli bir adalet tartışmasını başlatır.', '12-angry-men', '/MySort/frontend/img/posters/12-angry-men-22.jpg'],
    [23, 'Schindler\'s List', 'movie', 'Tarih', 1993, 'İkinci Dünya Savaşı sırasında Alman sanayici Oskar Schindler, başlangıçta kâr amacıyla Yahudi işçileri fabrikasında çalıştırmaya başlar. Zamanla tanık olduğu vahşet karşısında servetini ve hayatını ortaya koyarak binden fazla insanı soykırımdan kurtarır.', 'schindler-s-list', '/MySort/frontend/img/posters/schindler-s-list-23.jpg'],
    [24, 'Pulp Fiction', 'movie', 'Suç', 1994, 'Los Angeles\'ın yeraltı dünyasında iki tetikçi, bir boksör, bir gangsterin eşi ve iki soygunculuk yapan çiftin yolları kesişir. Doğrusal olmayan kurgusu, keskin diyalogları ve kara mizahıyla suç sinemasının en ikonik yapımlarından biridir.', 'pulp-fiction', '/MySort/frontend/img/posters/pulp-fiction-24.jpg'],
    [25, 'Yüzüklerin Efendisi: Yüzük Kardeşliği', 'movie', 'Fantezi', 2001, 'Genç hobbit Frodo Baggins, Karanlık Lord Sauron\'a ait Tek Yüzük\'ü miras alır ve onu yok etmek için tehlikeli bir yolculuğa çıkmak zorunda kalır. İnsanlar, elfler, cüceler ve büyücü Gandalf\'tan oluşan Yüzük Kardeşliği, Mordor\'a uzanan bu zorlu görevde ona eşlik eder.', 'yuzuklerin-efendisi-yuzuk-kardesligi', '/MySort/frontend/img/posters/yuzuklerin-efendisi-yuzuk-kardesligi-25.jpg'],
    [26, 'Yüzüklerin Efendisi: İki Kule', 'movie', 'Fantezi', 2002, 'Yüzük Kardeşliği\'nin dağılmasının ardından Frodo ve Sam, Mordor yolunda gizemli Gollum\'un rehberliğine mecbur kalır. Aragorn, Legolas ve Gimli ise Rohan krallığını Saruman\'ın devasa ordusuna karşı savunmak için Miğfer Dibi\'nde amansız bir savaşa hazırlanır.', 'yuzuklerin-efendisi-iki-kule', '/MySort/frontend/img/posters/yuzuklerin-efendisi-iki-kule-26.jpg'],
    [27, 'İyi, Kötü ve Çirkin', 'movie', 'Macera', 1966, 'Amerikan İç Savaşı\'nın ortasında üç silahşor, terk edilmiş bir mezarlıkta gömülü olan büyük bir altın hazinesinin peşine düşer. Çıkarları sürekli çatışan bu üç adam arasında kurulan kırılgan ittifak, unutulmaz bir düelloya uzanır.', 'iyi-kotu-ve-cirkin', '/MySort/frontend/img/posters/iyi-kotu-ve-cirkin-27.jpg'],
    [28, 'The Matrix', 'movie', 'Bilim Kurgu', 1999, 'Gündüzleri yazılım uzmanı, geceleri ise hacker olan Neo, yaşadığı dünyanın makineler tarafından yaratılmış dev bir simülasyon olduğunu öğrenir. Morpheus ve Trinity\'nin rehberliğinde gerçekliğe uyanan Neo, insanlığın kurtuluş mücadelesinde kilit bir rol üstlenir.', 'the-matrix', '/MySort/frontend/img/posters/the-matrix-28.jpg'],
    [29, 'Goodfellas', 'movie', 'Suç', 1990, 'Çocukluğundan beri gangster olmayı hayal eden Henry Hill, New York mafyasının içine girerek hızla yükselir. Para, güç ve lüks içinde geçen yılların ardından artan ihanetler ve paranoya, bu dünyanın acımasız bedelini ortaya çıkarır.', 'goodfellas', '/MySort/frontend/img/posters/goodfellas-29.jpg'],
    [30, 'Yedi', 'movie', 'Gerilim', 1995, 'Emekliliğine günler kalan deneyimli dedektif Somerset ve yeni ortağı Mills, yedi ölümcül günahı temel alarak cinayetler işleyen zeki bir seri katilin izini sürer. Yağmurlu ve kasvetli şehirde her yeni ipucu, ikiliyi korkunç bir sona yaklaştırır.', 'yedi', '/MySort/frontend/img/posters/yedi-30.jpg'],
    [31, 'Kuzuların Sessizliği', 'movie', 'Gerilim', 1991, 'Genç FBI ajanı adayı Clarice Starling, kurbanlarının derisini yüzen bir seri katili yakalayabilmek için yardım arar. Bu uğurda yüksek güvenlikli bir akıl hastanesinde tutulan zeki ve manipülatif yamyam psikiyatr Dr. Hannibal Lecter ile tehlikeli bir zihin oyununa girer.', 'kuzularin-sessizligi', '/MySort/frontend/img/posters/kuzularin-sessizligi-31.jpg'],
    [32, 'Yeşil Yol', 'movie', 'Dram', 1999, '1930\'ların Amerika\'sında idam mahkumlarının tutulduğu hapishanenin başgardiyanı Paul Edgecomb, iki çocuğun cinayetinden hüküm giyen dev cüsseli John Coffey ile tanışır. Coffey\'nin doğaüstü şifa yeteneğine tanık olan Edgecomb, onun masumiyetinden şüphe etmeye başlar.', 'yesil-yol', '/MySort/frontend/img/posters/yesil-yol-32.jpg'],
    [33, 'Er Ryan\'ı Kurtarmak', 'movie', 'Savaş', 1998, 'Normandiya Çıkarması\'nın kanlı kaosunun ardından Yüzbaşı John Miller ve ekibi, üç kardeşini savaşta kaybeden paraşütçü James Ryan\'ı sağ salim eve döndürmekle görevlendirilir. Düşman hatlarının gerisine yapılan bu yolculukta ekip, bir askerin hayatının bedelini sorgular.', 'er-ryan-i-kurtarmak', '/MySort/frontend/img/posters/er-ryan-i-kurtarmak-33.jpg'],
    [34, 'Hayat Güzeldir', 'movie', 'Dram', 1997, 'Neşeli ve hayalperest Guido, İkinci Dünya Savaşı\'nın gölgesinde oğlunu toplama kampının dehşetinden korumak için inanılmaz bir oyun kurar. Yaşadıkları her şeyin büyük bir yarışma olduğuna oğlunu inandırarak, karanlığın ortasında sevgi ve umudu ayakta tutar.', 'hayat-guzeldir', '/MySort/frontend/img/posters/hayat-guzeldir-34.jpg'],
    [35, 'Gladyatör', 'movie', 'Aksiyon', 2000, 'Roma ordusunun başarılı generali Maximus, imparatorun hain oğlu Commodus tarafından ihanete uğrayıp ailesini kaybeder ve köleleştirilir. Arenalarda gladyatör olarak savaşmaya başlayan Maximus, halkın sevgisini kazanarak intikamını almak için Roma\'ya geri döner.', 'gladyator', '/MySort/frontend/img/posters/gladyator-35.jpg'],
    [36, 'Piyanist', 'movie', 'Dram', 2002, 'Ünlü Polonyalı Yahudi piyanist Władysław Szpilman, İkinci Dünya Savaşı sırasında Varşova\'nın Alman işgali altına girmesiyle ailesini kaybeder. Yıkılmış şehrin harabeleri arasında tek başına saklanarak hayatta kalmaya çalışan Szpilman\'ın tek sığınağı müziğe olan tutkusudur.', 'piyanist', '/MySort/frontend/img/posters/piyanist-36.jpg'],
    [37, 'Köstebek', 'movie', 'Suç', 2006, 'Boston\'da İrlanda mafyası polis teşkilatının içine kendi adamını yerleştirirken, polis de mafyanın içine gizli bir ajan sızdırır. Yıllar geçtikçe iki köstebek de karşı tarafın kimliğini ortaya çıkarmak için zamana karşı ölümcül bir yarışa girer.', 'kostebek', '/MySort/frontend/img/posters/kostebek-37.jpg'],
    [38, 'Prestij', 'movie', 'Gizem', 2006, '19. yüzyıl sonu Londra\'sında iki yetenekli illüzyonist, trajik bir kazanın ardından amansız bir rekabete sürüklenir. Kusursuz numarayı yaratmak için takıntı haline gelen bu savaş, ikisinin de hayatını ve sevdiklerini tehlikeye atar.', 'prestij', '/MySort/frontend/img/posters/prestij-38.jpg'],
    [39, 'Whiplash', 'movie', 'Dram', 2014, 'Büyük bir caz davulcusu olmayı hayal eden genç Andrew Neiman, ülkenin en prestijli konservatuvarında acımasız eğitim yöntemleriyle tanınan Terence Fletcher\'ın orkestrasına seçilir. Mükemmelliğe ulaşma tutkusu, Andrew\'u hem fiziksel hem de psikolojik sınırlarının ötesine iter.', 'whiplash', '/MySort/frontend/img/posters/whiplash-39.jpg'],
    [40, 'Parazit', 'movie', 'Gerilim', 2019, 'Yoksulluk içinde yaşayan kurnaz Kim ailesi, sahte referanslarla kendilerini zengin Park ailesinin lüks malikanesine farklı görevlerle sızdırır. Başta kusursuz işleyen bu plan, evde saklı beklenmedik bir sırrın ortaya çıkmasıyla kontrolden çıkar.', 'parazit', '/MySort/frontend/img/posters/parazit-40.jpg'],
    [41, 'Aslan Kral', 'movie', 'Animasyon', 1994, 'Afrika savanlarının gelecekteki kralı genç aslan Simba, amcası Scar\'ın hain tuzağı sonucu babasını kaybeder ve sürgüne kaçar. Yıllar sonra yeni dostlarının da desteğiyle geçmişiyle yüzleşen Simba, hak ettiği tahtı geri almak için geri döner.', 'aslan-kral', '/MySort/frontend/img/posters/aslan-kral-41.jpg'],
    [42, 'Geleceğe Dönüş', 'movie', 'Bilim Kurgu', 1985, 'Lise öğrencisi Marty McFly, eksantrik bilim insanı Dr. Emmett Brown\'ın DeLorean otomobilinden yaptığı zaman makinesiyle yanlışlıkla 1955 yılına gider. Kendi varlığını kurtarmak için genç anne ve babasının birbirine aşık olmasını sağlamak zorundadır.', 'gelecege-donus', '/MySort/frontend/img/posters/gelecege-donus-42.jpg'],
    [43, 'Sevginin Gücü', 'movie', 'Aksiyon', 1994, 'New York\'ta yaşayan yalnız ve disiplinli tetikçi Léon, ailesi yozlaşmış polisler tarafından katledilen 12 yaşındaki komşusu Mathilda\'yı koruması altına alır. Zamanla aralarında sıra dışı bir bağ kurulurken, Léon kıza hayatta kalmayı ve mesleğinin inceliklerini öğretir.', 'sevginin-gucu', '/MySort/frontend/img/posters/sevginin-gucu-43.jpg'],
    [44, 'Steins;Gate', 'anime', 'Bilim Kurgu', 2011, 'Kendini çılgın bilim insanı ilan eden Rintaro Okabe ve arkadaşları, geçmişe mesaj gönderebilen bir mikrodalga düzeneği keşfeder. Zaman çizgilerini değiştirdikçe karanlık bir örgütün hedefi haline gelen Okabe, sevdiklerini kurtarmak için umutsuz bir döngüye girer.', 'steins-gate', '/MySort/frontend/img/posters/steins-gate-44.jpg'],
    [45, 'Hunter x Hunter', 'anime', 'Macera', 2011, 'Küçük Gon Freecss, efsanevi bir Avcı olan babasını bulmak için zorlu Avcı Sınavı\'na katılır. Yol boyunca Killua, Kurapika ve Leorio ile güçlü dostluklar kuran Gon, tehlikelerle dolu bir dünyada hem gücünü hem de sınırlarını keşfeder.', 'hunter-x-hunter', '/MySort/frontend/img/posters/hunter-x-hunter-45.jpg'],
    [46, 'Naruto: Shippuden', 'anime', 'Aksiyon', 2007, 'İki buçuk yıllık ağır eğitimin ardından köyüne dönen Naruto Uzumaki, artık çok daha güçlüdür. Gizemli Akatsuki örgütü kuyruklu canavarların peşine düşerken Naruto, hem köyünü korumak hem de eski dostu Sasuke\'yi karanlıktan geri getirmek için savaşır.', 'naruto-shippuden', '/MySort/frontend/img/posters/naruto-shippuden-46.jpg'],
    [47, 'One Piece', 'anime', 'Macera', 1999, 'Lastik adam güçlerine sahip neşeli korsan Monkey D. Luffy, efsanevi hazine One Piece\'i bulup Korsanlar Kralı olma hayaliyle denize açılır. Hasır Şapka Tayfası ile birlikte Grand Line\'ın tehlikeli sularında özgürlük ve dostluk uğruna destansı maceralara atılır.', 'one-piece', '/MySort/frontend/img/posters/one-piece-47.jpg'],
    [48, 'Dragon Ball Z', 'anime', 'Aksiyon', 1989, 'Dünya\'nın en güçlü savaşçısı Son Goku, kendisinin aslında uzaylı Saiyan ırkından geldiğini öğrenir. Gezegenin kaderini tehdit eden acımasız düşmanlar ortaya çıktıkça Goku ve arkadaşları sınırlarını aşarak yeni güç seviyelerine ulaşır.', 'dragon-ball-z', '/MySort/frontend/img/posters/dragon-ball-z-48.jpg'],
    [49, 'Cowboy Bebop', 'anime', 'Bilim Kurgu', 1998, '2071 yılında güneş sisteminin dört bir yanında suçluların peşine düşen bir grup ödül avcısı, Bebop adlı uzay gemisinde yaşamaktadır. Geçmişlerinin gölgelerinden kaçamayan Spike Spiegel ve ekibi, caz ezgileri eşliğinde hem aksiyon hem de hüzün dolu işlere atılır.', 'cowboy-bebop', '/MySort/frontend/img/posters/cowboy-bebop-49.jpg'],
    [50, 'Neon Genesis Evangelion', 'anime', 'Bilim Kurgu', 1995, 'İnsanlığı tehdit eden gizemli varlıklar olan Havarilere karşı savaşmak için devasa biyomekanik robotlar Evangelion\'lar geliştirilir. Babası tarafından pilot olmaya çağrılan içe kapanık Shinji Ikari, dünyayı koruma yükü ile kendi psikolojik travmaları arasında sıkışıp kalır.', 'neon-genesis-evangelion', '/MySort/frontend/img/posters/neon-genesis-evangelion-50.jpg'],
    [51, 'Code Geass: Lelouch of the Rebellion', 'anime', 'Aksiyon', 2006, 'Kutsal Britanya İmparatorluğu tarafından işgal edilen Japonya\'da sürgündeki prens Lelouch, başkasına mutlak itaat ettirebilme gücü Geass\'ı elde eder. Maskeli lider Zero kimliğiyle isyanı örgütleyen Lelouch, imparatorluğu yıkmak için zekice bir strateji yürütür.', 'code-geass-lelouch-of-the-rebellion', '/MySort/frontend/img/posters/code-geass-lelouch-of-the-rebellion-51.jpg'],
    [52, 'Jujutsu Kaisen', 'anime', 'Aksiyon', 2020, 'Lise öğrencisi Yuji Itadori, arkadaşlarını kurtarmak için lanetli bir tılsımı yutar ve güçlü lanet Ryomen Sukuna\'nın taşıyıcısı olur. Jujutsu Büyücülük Lisesi\'ne katılan Yuji, insanlığı tehdit eden karanlık lanetlerle amansız bir mücadeleye girer.', 'jujutsu-kaisen', '/MySort/frontend/img/posters/jujutsu-kaisen-52.jpg'],
    [53, 'Frieren: Beyond Journey\'s End', 'anime', 'Fantezi', 2023, 'Şeytan Kral\'ı yenen kahraman ekibinin uzun ömürlü elf büyücüsü Frieren, yoldaşlarının yaşlanıp birer birer ölmesinin ardından insanları yeterince tanımadığını fark eder. Yeni yol arkadaşlarıyla yeniden yola çıkan Frieren, anıların ve geçen zamanın değerini keşfeder.', 'frieren-beyond-journey-s-end', '/MySort/frontend/img/posters/frieren-beyond-journey-s-end-53.jpg'],
    [54, 'Vinland Saga', 'anime', 'Aksiyon', 2019, '11. yüzyılda Vikinglerin acımasız dünyasında büyüyen genç Thorfinn, babasını öldüren paralı asker lideri Askeladd\'dan intikam almak için onun birliğine katılır. Kan ve savaşla yoğrulan bu yolculuk, zamanla gerçek bir savaşçının ne anlama geldiğini sorgulatan derin bir hikayeye dönüşür.', 'vinland-saga', '/MySort/frontend/img/posters/vinland-saga-54.jpg'],
    [55, 'Monster', 'anime', 'Gerilim', 2004, 'Almanya\'da yaşayan başarılı beyin cerrahı Dr. Kenzo Tenma, siyasi baskılara rağmen belediye başkanı yerine küçük bir çocuğun hayatını kurtarmayı seçer. Yıllar sonra kurtardığı o çocuğun soğukkanlı bir seri katile dönüştüğünü öğrenen Tenma, hatasını düzeltmek için iz sürmeye başlar.', 'monster', '/MySort/frontend/img/posters/monster-55.jpg'],
    [56, 'Gintama', 'anime', 'Komedi', 2006, 'Uzaylı Amanto\'ların istila ettiği alternatif Edo döneminde samurayların kılıç taşıması yasaklanmıştır. Eskisi gibi iş bulamayan tembel ama usta kılıççı Gintoki Sakata, arkadaşlarıyla açtığı Yorozuya dükkanında absürt, komik ve zaman zaman duygu yüklü işler yapar.', 'gintama', '/MySort/frontend/img/posters/gintama-56.jpg'],
    [57, 'Mob Psycho 100', 'anime', 'Aksiyon', 2016, 'Sıradan görünmek isteyen utangaç ortaokul öğrencisi Shigeo "Mob" Kageyama, aslında olağanüstü psişik güçlere sahip bir esperdir. Duygularını bastırarak hayatını sürdürmeye çalışan Mob, sahtekar ustası Reigen ile çalışırken kendi gücüyle yüzleşmek zorunda kalır.', 'mob-psycho-100', '/MySort/frontend/img/posters/mob-psycho-100-57.jpg'],
    [58, 'Your Name (Kimi no Na wa)', 'anime', 'Romantik', 2016, 'Kırsal bir kasabada yaşayan Mitsuha ile Tokyo\'da yaşayan Taki, açıklanamayan bir şekilde rüyalarında birbirlerinin bedenlerinde uyanmaya başlar. Günlük hayatlarına bıraktıkları notlarla bağ kuran ikili, birbirlerini gerçekte bulmaya karar verdiklerinde zamanı aşan bir sırla karşılaşır.', 'your-name-kimi-no-na-wa', '/MySort/frontend/img/posters/your-name-kimi-no-na-wa-58.jpg'],
    [59, 'A Silent Voice (Koe no Katachi)', 'anime', 'Dram', 2016, 'İlkokulda işitme engelli sınıf arkadaşı Shoko\'ya zorbalık yapan Shoya, yıllar sonra kendi yalnızlığı ve pişmanlığıyla yüzleşir. Hayattan vazgeçmeden önce geçmişini telafi etmek isteyen Shoya, Shoko\'yu yeniden bularak ondan özür dilemenin ve gerçek bir bağ kurmanın yolunu arar.', 'a-silent-voice-koe-no-katachi', '/MySort/frontend/img/posters/a-silent-voice-koe-no-katachi-59.jpg'],
    [60, 'Princess Mononoke', 'anime', 'Fantezi', 1997, 'Lanetli bir yaban domuzu tarafından yaralanan genç savaşçı Ashitaka, tedaviyi ve barışı aramak için batıdaki ormanlara gider. Orada doğayı korumak için insanlarla savaşan kurtların büyüttüğü San ile sanayileşen Demir Kasaba arasındaki çatışmanın ortasında kalır.', 'princess-mononoke', '/MySort/frontend/img/posters/princess-mononoke-60.jpg'],
    [61, 'Howl\'s Moving Castle', 'anime', 'Fantezi', 2004, 'Mütevazı şapkacı Sophie, kıskanç bir cadının lanetiyle yaşlı bir kadına dönüştürülür ve büyüyü bozmanın yolunu aramaya çıkar. Yolu gizemli büyücü Howl\'un yürüyen şatosuyla kesişen Sophie, savaşın eşiğindeki bu büyülü dünyada hem şatonun hem de Howl\'un kalbini ısıtır.', 'howl-s-moving-castle', '/MySort/frontend/img/posters/howl-s-moving-castle-61.jpg'],
    [62, 'My Hero Academia', 'anime', 'Aksiyon', 2016, 'Neredeyse herkesin "Özgünlük" adı verilen süper güçlerle doğduğu bir dünyada, güçsüz doğan Izuku Midoriya en büyük kahraman olmayı hayal etmektedir. Efsanevi kahraman All Might ile tanışması, ona prestijli U.A. Lisesi\'nin kapılarını açar.', 'my-hero-academia', '/MySort/frontend/img/posters/my-hero-academia-62.jpg'],
    [63, 'Chainsaw Man', 'anime', 'Aksiyon', 2022, 'Büyük borçlar içinde hayatta kalmaya çalışan genç Denji, testere iblisi Pochita ile yaptığı anlaşma sayesinde uzuvlarını testereye dönüştürebilen bir hibrit olur. Kamu Güvenliği İblis Avcıları\'na katılan Denji, sıradan bir hayat hayali kurarken kanlı savaşların içine çekilir.', 'chainsaw-man', '/MySort/frontend/img/posters/chainsaw-man-63.jpg'],
    [64, 'Spy x Family', 'anime', 'Komedi', 2022, 'Usta casus Twilight, kritik bir barış görevi için bir hafta içinde sahte bir aile kurmak zorundadır. Ancak evlat edindiği Anya\'nın zihin okuyabilen bir telepat, evlendiği Yor\'un ise gizli bir suikastçı olduğundan ikisi de birbirinden habersizdir.', 'spy-x-family', '/MySort/frontend/img/posters/spy-x-family-64.jpg'],
    [65, 'Haikyuu!!', 'anime', 'Spor', 2014, 'Kısa boyuna rağmen voleybol sahasında "Küçük Dev" gibi uçmayı hayal eden Shoyo Hinata, Karasuno Lisesi voleybol takımına katılır. Ezeli rakibi dahi pasör Tobio Kageyama ile aynı takımda oynamak zorunda kalan Hinata, ulusal turnuva için ter döker.', 'haikyuu', '/MySort/frontend/img/posters/haikyuu-65.jpg'],
    [66, 'Violet Evergarden', 'anime', 'Dram', 2018, 'Savaşta yalnızca bir silah olarak yetiştirilen eski asker Violet, savaş bittikten sonra insanların duygularını mektuplara aktaran bir Otomatik Anı Bebeği olarak çalışmaya başlar. Her mektupta başka hayatlara dokunan Violet, komutanının kendisine söylediği "Seni seviyorum" sözünün anlamını arar.', 'violet-evergarden', '/MySort/frontend/img/posters/violet-evergarden-66.jpg'],
    [67, 'Bleach', 'anime', 'Aksiyon', 2004, 'Ruhları görebilen lise öğrencisi Ichigo Kurosaki, ailesini bir Hollow saldırısından korumak isterken Ölüm Meleği Rukia\'nın güçlerini devralır. Kendini Ruh Cemiyeti ile ölümsüz düşmanlar arasındaki büyük çatışmaların içinde bulan Ichigo, sevdiklerini korumak için savaşır.', 'bleach', '/MySort/frontend/img/posters/bleach-67.jpg'],
    [68, 'Solo Leveling', 'anime', 'Fantezi', 2024, 'Canavarlarla dolu zindanların açıldığı dünyada "İnsanlığın En Zayıf Avcısı" olarak bilinen Sung Jinwoo, ölümcül bir çifte zindanda neredeyse hayatını kaybeder. Gizemli bir "Sistem" tarafından seçilen Jinwoo, seviye atlayabilen tek avcı olarak akılalmaz bir güce ulaşır.', 'solo-leveling', '/MySort/frontend/img/posters/solo-leveling-68.jpg'],
    [69, 'Better Call Saul', 'series', 'Suç', 2015, 'Breaking Bad öncesinde geçen hikaye, küçük çaplı dolandırıcı ve iyi niyetli avukat Jimmy McGill\'in ahlaki sınırlarını yavaş yavaş yitirişini anlatır. Hukuk dünyasında saygı görmeye çalışan Jimmy, zamanla yeraltı dünyasının kurnaz avukatı Saul Goodman\'a dönüşür.', 'better-call-saul', '/MySort/frontend/img/posters/better-call-saul-69.jpg'],
    [70, 'The Sopranos', 'series', 'Suç', 1999, 'New Jersey\'deki İtalyan mafya ailesinin patronu Tony Soprano, hem suç imparatorluğunun acımasız işlerini hem de sorunlu aile hayatını dengelemeye çalışır. Yaşadığı panik ataklar nedeniyle gizlice bir psikiyatriste gitmeye başlayan Tony, güç ve vicdan arasında sıkışır.', 'the-sopranos', '/MySort/frontend/img/posters/the-sopranos-70.jpg'],
    [71, 'The Wire', 'series', 'Suç', 2002, 'Baltimore sokaklarındaki uyuşturucu ticareti ile emniyet güçleri arasındaki mücadele, şehrin tüm kurumları üzerinden gerçekçi bir dille anlatılır. Her sezon liman işçilerinden belediyeye, okullardan medyaya kadar sistemin farklı bir çarkını mercek altına alır.', 'the-wire', '/MySort/frontend/img/posters/the-wire-71.jpg'],
    [72, 'Sherlock', 'series', 'Gizem', 2010, 'Ünlü dedektif Sherlock Holmes, 21. yüzyıl Londra\'sında akıllı telefonlar ve modern adli yöntemlerle karmaşık cinayetleri çözmektedir. Afganistan gazisi Dr. John Watson ile kurduğu ortaklık, onları dahi suç dehası Moriarty ile tehlikeli bir oyuna sürükler.', 'sherlock', '/MySort/frontend/img/posters/sherlock-72.jpg'],
    [73, 'Friends', 'series', 'Komedi', 1994, 'New York\'ta yaşayan Rachel, Monica, Phoebe, Joey, Chandler ve Ross, yirmili yaşlarının başından itibaren hayatın tüm iniş çıkışlarını birlikte göğüsler. Central Perk kahvecisindeki buluşmalarıyla kariyer, aşk ve dostluk dolu unutulmaz bir on yıl geçirirler.', 'friends', '/MySort/frontend/img/posters/friends-73.jpg'],
    [74, 'The Office', 'series', 'Komedi', 2005, 'Scranton\'daki Dunder Mifflin kağıt şirketinin ofisinde çalışanların günlük hayatı bir belgesel ekibi tarafından kaydedilir. Kendini dünyanın en iyi patronu sanan Michael Scott\'ın tuhaf şakaları ve çalışanların ofis içi romantizmleri absürt bir komedi sunar.', 'the-office', '/MySort/frontend/img/posters/the-office-74.jpg'],
    [75, 'Peaky Blinders', 'series', 'Suç', 2013, 'Birinci Dünya Savaşı sonrası Birmingham sokaklarında kasketlerine jilet diken Shelby ailesi, acımasız çetesiyle yasa dışı bahis ve kaçakçılık dünyasında hızla yükselir. Zeki ve hırslı lider Tommy Shelby, ailesini imparatorluğa taşırken devletin ve rakiplerinin hedefi olur.', 'peaky-blinders', '/MySort/frontend/img/posters/peaky-blinders-75.jpg'],
    [76, 'True Detective', 'series', 'Suç', 2014, 'Her sezonunda farklı bir suç hikayesini ve dedektif ekibini konu alan antoloji dizisinin ilk sezonunda Rust Cohle ve Martin Hart, Louisiana\'da yıllara yayılan ritüel cinayetleri araştırır. Karanlık atmosferi ve felsefi diyaloglarıyla gerilimi en üst seviyede tutar.', 'true-detective', '/MySort/frontend/img/posters/true-detective-76.jpg'],
    [77, 'Band of Brothers', 'series', 'Savaş', 2001, 'İkinci Dünya Savaşı sırasında ABD Ordusu\'nun 101. Hava İndirme Tümeni\'ne bağlı Easy Bölüğü\'nün gerçek hikayesini takip eder. Zorlu eğitim kamplarından Normandiya Çıkarması\'na ve Avrupa\'nın kurtuluşuna uzanan askerlerin kardeşliği çarpıcı bir şekilde anlatılır.', 'band-of-brothers', '/MySort/frontend/img/posters/band-of-brothers-77.jpg'],
    [78, 'Black Mirror', 'series', 'Bilim Kurgu', 2011, 'Her bölümünde bağımsız hikayeler sunan dizi, modern teknolojinin ve dijital bağımlılığın insan doğası üzerindeki karanlık yansımalarını inceler. Yakın gelecekte geçen öyküler, ilerlemenin bedelini ve toplumun kırılganlığını rahatsız edici bir gerçekçilikle sorgular.', 'black-mirror', '/MySort/frontend/img/posters/black-mirror-78.jpg'],
    [79, 'The Last of Us', 'series', 'Dram', 2023, 'Ölümcül bir mantar salgınının medeniyeti çökertmesinden yirmi yıl sonra, yıpranmış kaçakçı Joel, bağışıklığı olan 14 yaşındaki Ellie\'yi karantina bölgesinden çıkarmakla görevlendirilir. Yıkılmış Amerika boyunca yaptıkları yolculukta hayatta kalmak için birbirlerine tutunurlar.', 'the-last-of-us', '/MySort/frontend/img/posters/the-last-of-us-79.jpg'],
    [80, 'Severance', 'series', 'Bilim Kurgu', 2022, 'Lumon Industries çalışanları, iş anıları ile özel hayat anılarını cerrahi bir işlemle birbirinden tamamen ayırmıştır. İşyerindeki benlikleri dış dünyaya dair hiçbir şey bilmezken, ekipten Mark ve arkadaşları şirketin ardındaki karanlık gerçeği sorgulamaya başlar.', 'severance', '/MySort/frontend/img/posters/severance-80.jpg'],
    [81, 'Succession', 'series', 'Dram', 2018, 'Küresel medya devi Waystar Royco\'nun yaşlanan patronu Logan Roy\'un sağlığı bozulunca, dört çocuğu arasında şirketin kontrolü için amansız bir taht savaşı başlar. Zenginlik, ihanet ve aile içi çekişmeler keskin bir hicivle ekrana taşınır.', 'succession', '/MySort/frontend/img/posters/succession-81.jpg'],
    [82, 'Arcane', 'series', 'Animasyon', 2021, 'Zengin ve teknolojik Piltover şehri ile yoksul yeraltı kenti Zaun arasındaki gerilim tırmanırken, iki kız kardeş Vi ve Jinx zıt saflara savrulur. Sihirli Hextech teknolojisi ve politik entrikalar, bu büyülü dünyada geri dönüşü olmayan bir çatışmayı tetikler.', 'arcane', '/MySort/frontend/img/posters/arcane-82.jpg'],
    [83, 'Avatar: The Last Airbender', 'series', 'Animasyon', 2005, 'Ateş Ulusu\'nun başlattığı yüz yıllık savaşın ortasında, dört elementi bükebilen son Hava Bükücü genç Avatar Aang buzdan uyanır. Katara ve Sokka ile dünyayı gezen Aang, tüm elementlerde ustalaşıp dünyaya dengeyi geri getirmek zorundadır.', 'avatar-the-last-airbender', '/MySort/frontend/img/posters/avatar-the-last-airbender-83.jpg'],
    [84, 'House M.D.', 'series', 'Dram', 2004, 'Uyumsuz, iğneleyici ama dahi teşhis uzmanı Dr. Gregory House, başka hiçbir doktorun çözemediği gizemli hastalıkların peşine düşer. Genç ekibiyle birlikte tıbbi bulmacaları çözerken kendi fiziksel acıları ve insanlarla kurduğu sorunlu ilişkilerle mücadele eder.', 'house-m-d', '/MySort/frontend/img/posters/house-m-d-84.jpg'],
    [85, 'Dexter', 'series', 'Suç', 2006, 'Miami Polis Departmanı\'nda kan sıçraması analisti olarak çalışan Dexter Morgan, geceleri yalnızca adaletten kaçan suçluları avlayan bir seri katildir. Üvey babasının öğrettiği katı kurallara uyarak ikili hayatını gizlemeye çalışan Dexter, her sezon yeni bir düşmanla yüzleşir.', 'dexter', '/MySort/frontend/img/posters/dexter-85.jpg'],
    [86, 'Vikings', 'series', 'Tarih', 2013, 'Efsanevi İskandinav çiftçi ve savaşçı Ragnar Lothbrok, batıdaki bilinmeyen zengin topraklara yelken açma hayaliyle köyündeki geleneklere meydan okur. Kardeşi Rollo ve karısı Lagertha ile İngiltere\'ye yaptığı akınlar, onu Viking dünyasının en büyük liderlerinden biri haline getirir.', 'vikings', '/MySort/frontend/img/posters/vikings-86.jpg'],
    [87, 'Narcos', 'series', 'Suç', 2015, '1980\'lerde Kolombiya\'da kokain ticaretini küresel bir imparatorluğa dönüştüren Pablo Escobar\'ın yükselişi ve düşüşü gerçek olaylardan esinlenerek anlatılır. DEA ajanları Steve Murphy ve Javier Peña, Medellín Karteli\'ni çökertmek için ölümcül bir operasyon yürütür.', 'narcos', '/MySort/frontend/img/posters/narcos-87.jpg'],
    [88, 'Mr. Robot', 'series', 'Gerilim', 2015, 'Sosyal anksiyete ve depresyonla boğuşan siber güvenlik mühendisi Elliot Alderson, geceleri adalet dağıtan bir hacker olarak yaşar. "Mr. Robot" adlı gizemli bir anarşist tarafından yeraltı hacker grubu fsociety\'ye davet edilince küresel finans sistemini yıkmayı hedefler.', 'mr-robot', '/MySort/frontend/img/posters/mr-robot-88.jpg'],
    [89, 'The Boys', 'series', 'Aksiyon', 2019, 'Süper kahramanların dev bir şirket tarafından pazarlanan yozlaşmış ünlülere dönüştüğü bir dünyada, sıradan insanlardan oluşan "The Boys" ekibi adaleti sağlamak için harekete geçer. Güçsüz olmalarına rağmen Vought şirketinin kirli sırlarını ortaya çıkarmaya kararlıdırlar.', 'the-boys', '/MySort/frontend/img/posters/the-boys-89.jpg'],
    [90, 'Fargo', 'series', 'Suç', 2014, 'Minnesota\'nın karlı kasabalarında sıradan insanların küçük bir yalanı ya da açgözlülüğü, kısa sürede kanlı bir suç zincirine dönüşür. Coen Kardeşler\'in aynı adlı filminden esinlenen dizi, kara mizahı ve soğukkanlı suç hikayelerini bir araya getirir.', 'fargo', '/MySort/frontend/img/posters/fargo-90.jpg'],
    [91, 'How I Met Your Mother', 'series', 'Komedi', 2005, '2030 yılında Ted Mosby, çocuklarına anneleriyle nasıl tanıştığının uzun ve dolambaçlı hikayesini anlatmaya başlar. Manhattan\'da dört yakın arkadaşı Marshall, Lily, Robin ve Barney ile geçirdiği eğlenceli ve romantik yıllar, unutulmaz anılarla doludur.', 'how-i-met-your-mother', '/MySort/frontend/img/posters/how-i-met-your-mother-91.jpg'],
    [92, 'Lost', 'series', 'Gizem', 2004, 'Sidney\'den Los Angeles\'a giden Oceanic 815 sefer sayılı uçak, haritalarda yer almayan gizemli bir tropik adaya düşer. Hayatta kalan yolcular bir yandan kurtulmayı beklerken, adanın doğaüstü sırları ve kendi geçmişlerinin gizli bağlantılarıyla yüzleşir.', 'lost', '/MySort/frontend/img/posters/lost-92.jpg'],
    [93, 'The Mandalorian', 'series', 'Bilim Kurgu', 2019, 'Galaktik İmparatorluk\'un çöküşünün ardından galaksinin dış halkalarında çalışan yalnız ödül avcısı Din Djarin, Güç\'e duyarlı gizemli bir çocuğu teslim almakla görevlendirilir. Onu teslim etmek yerine korumayı seçen Mandalorian, ikiliyi tehlikeli bir kaçışın içine sokar.', 'the-mandalorian', '/MySort/frontend/img/posters/the-mandalorian-93.jpg'],
];

$contentStmt = $pdo->prepare(
    'INSERT INTO content (content_id, title, type, genre, release_year, summary, cover_image, poster_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$contentIds = [];
foreach ($contents as $c) {
    $poster = is_file(POSTER_DIR . '/' . basename($c[7])) ? $c[7] : '';
    $contentStmt->execute([$c[0], $c[1], $c[2], $c[3], $c[4], $c[5], $c[6], $poster]);
    $contentIds[$c[1]] = (int)$c[0];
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