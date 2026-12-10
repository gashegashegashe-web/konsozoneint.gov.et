<?php
/**
 * Shared layout for standalone institutional profile pages.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

$profile = getOrgProfile();
$sections = [
    'history' => [
        'title' => 'Institutional History',
        'description' => 'Learn how the office was established and the responsibilities that guide its work.',
        'icon' => 'bi-clock-history',
    ],
    'mission' => [
        'title' => 'Mission and Vision',
        'description' => 'Discover the vision, mission, and values shaping local innovation and technology.',
        'icon' => 'bi-bullseye',
    ],
    'alignment' => [
        'title' => 'Institutional Alignment',
        'description' => 'Explore how local priorities align with regional and national innovation strategies.',
        'icon' => 'bi-diagram-3',
    ],
];
$historyHeroImages = [
    'images/alignment/office suport.jpg',
    'images/Home Hero/Civil Servant Literacy Training Session.jpg',
    'images/Home Hero/Hard wore repair.jpg',
    'images/Home Hero/student aparantship practice.jpg',
];

if (!isset($sections[$aboutSection])) {
    http_response_code(404);
    exit('About section not found.');
}

$pageTitle = $sections[$aboutSection]['title'];
require __DIR__ . '/header.php';
require __DIR__ . '/navbar.php';
?>

<section class="about-page-hero about-page-hero-<?= htmlspecialchars($aboutSection, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($aboutSection === 'history'): ?>
        <div id="historyHeroCarousel" class="history-hero-carousel carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="6000" aria-label="History page slideshow">
            <div class="carousel-indicators">
                <?php foreach ($historyHeroImages as $index => $image): ?>
                    <button type="button" data-bs-target="#historyHeroCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>"<?= $index === 0 ? ' aria-current="true"' : '' ?> aria-label="Slide <?= $index + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
                <?php foreach ($historyHeroImages as $index => $image): ?>
                    <div class="carousel-item history-hero-slide<?= $index === 0 ? ' active' : '' ?>">
                        <img class="history-hero-image<?= $index === 0 ? ' history-hero-image--contain' : '' ?>" src="<?= BASE_URL . str_replace('%2F', '/', rawurlencode($image)) ?>" alt=""<?= $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#historyHeroCarousel" data-bs-slide="prev" aria-label="Previous slide">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#historyHeroCarousel" data-bs-slide="next" aria-label="Next slide">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
        </div>
    <?php endif; ?>
    <div class="container">
        <div class="about-hero-content<?= $aboutSection === 'mission' ? ' about-hero-content-mission' : '' ?>">
            <?php if ($aboutSection === 'mission'): ?>
                <div class="about-hero-copy">
            <?php endif; ?>
            <h1><?= htmlspecialchars($sections[$aboutSection]['title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($sections[$aboutSection]['description'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($aboutSection === 'mission'): ?>
                </div>
                <span class="about-hero-divider" aria-hidden="true"></span>
                <div class="about-hero-brand-art">
                    <img src="<?= BASE_URL ?>images/logo/mission-vision-emblem.webp" alt="MInT technology emblem without text" width="250" height="320">
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<main class="container py-5 about-section-content<?= $aboutSection === 'history' ? ' about-history-page' : '' ?>">
    <div class="about-section-primary<?= $aboutSection === 'alignment' ? ' about-section-primary-alignment' : '' ?>">
            <?php if ($aboutSection === 'history'): ?>
                <?php
                    $isAmharic = siteLanguage() === 'am';
                    $historyAmharic = [
                        ['period' => '1994–1995', 'title' => 'አቅም ግንባት መዋቅር', 'text' => 'ከክልል እስከ ቀበሌ የሚታየውን የልማት ተግባራት ማከናወን አቅም ለመገንባት በአዋጅ ቁጥር 36/1994 እና በተሻሻለው አዋጅ ቁጥር 64/1995 የአቅም ግንባታ ማስተባበሪያ ቢሮ ተቋቋመ።'],
                        ['period' => '1996–2000', 'title' => 'የአይቲ አቅም ግንባት', 'text' => 'ከ1996 ዓ.ም የአይቲ አቅም ግንባታ ፕሮግራም በክፍል ደረጃ፣ ከ1998 ዓ.ም በመምሪያ ደረጃ፣ እና ከ2000 ዓ.ም ጀምሮ በቢሮ ደረጃ ተደራጅቶ ሥራ ጀመረ።'],
                        ['period' => '2002–2003', 'title' => 'የአይቲ እና መገናኛ ቴክኖሎጂ', 'text' => 'በአዋጅ ቁጥር 127/2002 በአቅም ግንባታ ቢሮ ሥር የአይቲ ልማት ኤጀንሲ፣ እና በአዋጅ ቁጥር 133/2003 የክልሉ የመገናኛና መረጃ ቴክኖሎጂ ኤጀንሲ ሆኖ ተቋቋመ።'],
                        ['period' => '2009–2011', 'title' => 'የሳይንስና ቴክኖሎጂ ልማት', 'text' => 'ቀደም የነበሩ ማዕከላት እና ክፍሎች ተደራጅተው፣ በአዋጅ ቁጥር 182/2009 እና በደንብ ቁጥር 162/2011 የሳይንስና ቴክኖሎጂ ልማት ኤጀንሲ ሆነ።'],
                        ['period' => '2012 ዓ.ም', 'title' => 'የሳይንስና መረጃ ቴክኖሎጂ ቢሮ', 'text' => 'በአዋጅ ቁጥር 180/2012 የመረጃ ኮሙኒኬሽን ቴክኖሎጂ ኤጀንሲና የሳይንስና ቴክኖሎጂ ልማት ኤጀንሲ ተግባራት በአንድ ተዋህደው የሳይንስና መረጃ ቴክኖሎጂ ቢሮ ተቋቋመ።'],
                        ['period' => '2018 ዓ.ም', 'title' => 'ወደ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት ሽግጥ', 'text' => 'በ2018 ዓ.ም የቴክኖሎጂና ፈጠራ ስራዎች በላይ ትኩረት እንዲሰጣቸው ተቋማዊ ዝግጅቱ ተሻሽሎ ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት ሆነ።'],
                    ];
                    $historyEnglish = [
                        ['period' => '1994–1995', 'title' => 'Establishment of the Capacity-Building Structure', 'text' => 'The office began taking shape under the capacity-building structure established to coordinate development policies and strategies and strengthen the capacity of government institutions. This institutional arrangement was formed under Proclamation No. 34/95 and supported by capacity-building reforms in subsequent proclamations.'],
                        ['period' => '1996–2000', 'title' => 'ICT Capacity-Building Operations', 'text' => 'The sector began operations in 1996 as a division-level unit working on information and communication technology capacity building. It was reorganized at department level in 1998 and started operating at office level in July 2000.'],
                        ['period' => '2002–2003', 'title' => 'Regional ICT and Communication Agencies', 'text' => 'To clearly organize the executive offices in the region and define their powers and responsibilities, the ECOTE Development Agency was established under the Capacity-Building Office through the reissued Regulation No. 127/2002. In 2003, Regulation No. 133/2003 reorganized the institution as the Regional Communication and Information Technology Agency.'],
                        ['period' => '2008', 'title' => 'Transfer to Public Service Administration', 'text' => 'In 2008, responsibility for the institution was transferred to the Regional Public Service and Human Resources Development Office. This arrangement was established through the amended Regulation for the Establishment of Executive Institutions No. 136/2008.'],
                        ['period' => '2009', 'title' => 'Science and Technology Development Agency', 'text' => 'In addition to technology research and transfer responsibilities, science and technology activities were assigned to the institution. It was then established as the Science and Technology Development Agency under Regulation No. 152/2009 and continued coordinating science and technology programs.'],
                        ['period' => '2012 EC–Present', 'title' => 'Merger and Office-Level Reorganization', 'text' => 'In line with national directions for reorganizing government institutions to improve service delivery, the Information and Communication Technology Agency and the Science and Technology Development Institute merged their responsibilities and functions. They were reorganized into the Konso Zone Innovation Technology Office.'],
                    ];
                ?>
                <section class="about-detail-section history-formation-section">
                    <h2 class="section-title mb-3"><?= $isAmharic ? 'የጽ/ቤቱ አደረጃጀትና ታሪክ' : 'Office Formation and Institutional History' ?></h2>
                    <div class="history-reading-copy">
                        <?php if ($isAmharic): ?>
                            <p class="mb-3">የጽ/ቤቱ ታሪክ ከ1994–1995 ዓ.ም የአቅም ግንባት ማስተባበሪያ ቢሮ በመቋቋም ተጀምሯል። ከ1996 ዓ.ም ጀምሮ በመረጃና መገናኛ ቴክኖሎጂ አቅም ግንባት የተሰማራ እና በ1998 በመምሪያ፣ እና ከጁላይ 2000 ጀምሮ በቢሮ ደረጃ ተደራጅቶ ሥራ ጀምሯል።</p>
                            <p class="mb-3">በአዋጅ ቁጥር 127/2002 የአቅም ግንባታ ቢሮ ሥር የECOTE ልማት ኤጀንሲ ተቋቋመ። በኋላ በአዋጅ ቁጥር 133/2003 የክልሉ የመገናኛና መረጃ ቴክኖሎጂ ኤጀንሲ ሆኖ ተደራጅቷል። እ.ኤ.አ. በ2008 ኃላፊነቱ ወደ የክልሉ የህዝብ አገልግሎትና ሰው ሃይል ልማት ቢሮ ተዛወረ እና በተሻሻለው የስራ አስፈፃሚ ተቋማት ማቋቋሚያ አዋጅ ቁጥር 136/2008 ተመሠረተ።</p>
                            <p class="mb-3">በአዋጅ ቁጥር 152/2009 የቴክኖሎጂ ምርምርና ማስተላለፍ ተግባር በተጨማሪ የሳይንስና ቴክኖሎጂ ስራዎች ተሰጡትና የሳይንስና ቴክኖሎጂ ልማት ኤጀንሲ ተቋቋመ። በሀገር አቀፍ የመንግስት አገልግሎት አደረጃጀት ለውጥ መሠረት የመረጃ ኮሙኒኬሽን ቴክኖሎጂ ኤጀንሲና የሳይንስና ቴክኖሎጂ ልማት ኢንስቲትዩት ኃላፊነታቸውን አዋህደው በቢሮ ደረጃ ተደራጅተው የሳይንስና መረጃ ቴክኖሎጂ ቢሮ ተቋቋሙ።</p>
                            <p class="mb-0">እንደዚህም በ2019 ዓ.ም የቀድሞው የሳይንስና መረጃ ቴክኖሎጂ ቢሮ ወደ ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት ተለወጠ። ይህ ለውጥ የቴክኖሎጂ ፈጠራ፣ ዲጂታል ሽግግር፣ የሳይንስና ቴክኖሎጂ ማስተላለፍ እና የአካባቢ ፈጠራዎችን ማሳደግ ከሚያስፈልገው የመንግሥት ስትራቴጂ ጋር ይጣጣማል።</p>
                        <?php else: ?>
                            <p class="mb-3">The office's history began with the capacity-building structure established from 1994 to 1995 to coordinate development policies and strategies and strengthen institutional capacity. From 1996, the sector began operating in information and communication technology capacity-building. It was organized at division level in 1996, moved to department level in 1998, and began operating at office level in July 2000.</p>
                            <p class="mb-3">To organize the executive offices in the region and define their powers and responsibilities, the ECOTE Development Agency was established under the Capacity-Building Office under the reissued Regulation No. 127/2002. Regulation No. 133/2003 later reorganized it as the Regional Communication and Information Technology Agency. In 2008, responsibility was transferred to the Regional Public Service and Human Resources Development Office and established under the amended Regulation for the Establishment of Executive Institutions No. 136/2008.</p>
                            <p class="mb-3">Through Regulation No. 152/2009, science and technology activities were added to the technology research and transfer mandate, and the institution was established as the Science and Technology Development Agency. In line with national reforms for organizing government institutions to improve service delivery, the Information and Communication Technology Agency and the Science and Technology Development Institute merged their responsibilities and functions. They were reorganized at office level as the Office of Science and Information Technology.</p>
                            <p class="mb-0">In 2019, the government established the Konso Zone Innovation Technology Office. This transformation reflected a wider national and regional policy direction that places greater emphasis on innovation, digital transformation, science and technology transfer, and the development of local solutions.</p>
                        <?php endif; ?>
                    </div>
                    <div class="about-detail-card mandate-card p-4 bg-light rounded-4 border-start border-4 mt-3">
                        <h2 class="mandate-title h4 fw-bold text-navy mb-3"><i class="bi bi-info-circle me-2" aria-hidden="true"></i><?= $isAmharic ? 'የዞኑ መምሪያ ተግባራትና ኃላፊነቶች' : 'Zonal Department Functions and Responsibilities' ?></h2>
                        <?php if ($isAmharic): ?>
                            <div class="about-mandate-lines">
                                <p>በተመደበው ሥልጣን መሠረት የፌዴራልና የክልል የሳይንስ፣ ቴክኖሎጂ፣ ፈጠራና ዲጂታል ለውጥ ፖሊሲዎችና ፕሮግራሞች በኮንሶ ዞን እንዲፈጸሙ ማስተባበር፤ ከክልሉ ተገቢ አካላት ጋር በመስራት ከዞኑ የልማት ቅድሚያዎች ጋር ማጣጣም።</p>
                                <p>በዞኑ የመንግሥት መሥሪያ ቤቶችና በወረዳና በከተማ አስተዳደር ጽ/ቤቶች ያሉ የሳይንስ፣ የቴክኖሎጂና የዲጂታል አገልግሎት ፍላጎቶችንና እድሎችን መለየት፤ ቅድሚያ የተሰጣቸው ዕቅዶችንና የድጋፍ ሀሳቦችን ማዘጋጀት።</p>
                                <p>ለዞንና ለወረዳ/ከተማ ጽ/ቤቶች የመረጃ ሥርዓቶች፣ ድረ ገጾች፣ ሶፍትዌሮች፣ ኔትወርኮችና የኮምፒውተር መሣሪያዎች ቴክኒካዊ ድጋፍ፣ ጥገናና ችግር ፈቺ አገልግሎት መስጠት ወይም ማስተባበር።</p>
                                <p>የምርምር ውጤቶችን ተግባራዊ መጠቀም፣ ተገቢ ቴክኖሎጂዎችን ማስተላለፍና ማላመድ፣ የአካባቢ ፈጠራዎችን ማበረታታት እና በመንግሥት ተቋማት፣ ትምህርት ቤቶች፣ የሙያና ቴክኒክ ተቋማት፣ የምርምር ተቋማትና ንግድ ሥራዎች መካከል ትብብር ማጠናከር።</p>
                                <p>ለዞንና ለወረዳ ሠራተኞች፣ ተቋማትና ማኅበረሰቦች በሳይንስ፣ በቴክኖሎጂ፣ በዲጂታል ክህሎትና በፈጠራ ዙሪያ የግንዛቤ ማስጨበጫ፣ ሥልጠናና የአቅም ግንባታ ድጋፍ ማስተባበር።</p>
                                <p>ስለ አእምሯዊ ንብረት ጥበቃ ግንዛቤ ማሳደግ፣ ፈጣሪዎችንና ተመራማሪዎችን ስለ ምዝገባና የጥበቃ ሂደቶች መምራት እና ለሚመለከተው ባለሥልጣን ማገናኘት።</p>
                                <p>የዞን ዘርፍ መምሪያዎችን፣ ወረዳዎችን፣ የክልል ቢሮዎችን፣ የትምህርትና የምርምር ተቋማትን፣ የግል ዘርፉንና አጋር አካላትን በማሳተፍ የጋራ የሳይንስ፣ ቴክኖሎጂና ፈጠራ ሥራዎችን ማስተባበር።</p>
                                <p>የመምሪያውንና የወረዳ ድጋፍ ሥራዎችን መከታተልና መገምገም፣ ትክክለኛ መረጃ መሰብሰብ፣ ሪፖርት ማቅረብ እና የአፈጻጸም ማሻሻያ ምክረ ሀሳቦችን ማቅረብ።</p>
                                <p>ተገቢውን የጥራትና የደህንነት መስፈርቶች መከተል፤ በጨረር ጥበቃና በሌሎች ልዩ የቴክኒክ ጉዳዮች ከሚመለከታቸው ባለሥልጣናት ጋር መስራት።</p>
                                <p>የመምሪያውን ዕቅድ፣ በጀት፣ የሰው ኃይል፣ መሣሪያዎችና ሰነዶች በሚመለከታቸው ሕጎችና መመሪያዎች መሠረት ማስተዳደር፤ በዞኑ አስተዳደር የሚመደቡ ሌሎች ተዛማጅ ተግባራትን ማከናወን።</p>
                            </div>
                        <?php else: ?>
                            <div class="about-mandate-lines">
                                <p>Within its assigned mandate, coordinate the implementation of national and regional science, technology, innovation, and digital-transformation policies and programs in Konso Zone, adapting priorities in collaboration with the relevant regional bodies.</p>
                                <p>Identify science, technology, and digital-service needs and opportunities across zonal public institutions and woreda and town offices; prepare prioritized plans and proposals for support.</p>
                                <p>Provide or coordinate technical support, maintenance, and troubleshooting for information systems, websites, software, networks, and computer equipment used by the Department and woreda and town offices.</p>
                                <p>Promote the practical use of research, transfer and adaptation of appropriate technologies, local innovation, and collaboration among public institutions, schools, TVETs, research organizations, businesses, and innovators.</p>
                                <p>Coordinate awareness, training, and capacity-building in science, technology, digital skills, and innovation for zonal and woreda staff, institutions, and communities.</p>
                                <p>Raise awareness of intellectual-property protection, guide researchers and innovators on documentation and protection processes, and refer them to the competent authorities.</p>
                                <p>Coordinate joint science, technology, and innovation activities with zonal sector departments, woreda offices, regional bureaus, education and research institutions, the private sector, and development partners.</p>
                                <p>Monitor and evaluate the Department's activities and support to woreda offices, maintain reliable information, submit performance reports, and recommend improvements.</p>
                                <p>Support compliance with applicable quality and safety requirements, working with the competent authorities on radiation protection and other specialized technical matters.</p>
                                <p>Manage the Department's plans, budget, personnel, equipment, and records in accordance with applicable laws and directives, and carry out other related duties assigned by the Zone Administration.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php elseif ($aboutSection === 'mission'): ?>
                <?php
                    $isAmharic = siteLanguage() === 'am';
                    $visionAmharic = 'እ.ኤ.አ. በ2030 የመረጃና የመዋወት ቴክኖሎጂን በፍጥነት መማር፣ ማልማት፣ መፍጠር፣ ማላመድ እና መጠቀም የሚቻልበትን ውጤታማና ሚዛናዊ የመረጃ ቴክኖሎጂ አቅም በመገንባት ማየት።';
                    $missionAmharic = 'ለመረጃው ማህበረሰብ ኢኮኖሚያዊ ልማት ጉልህ አስተዋፅዖ የሚያደርጉ የሳይንስና የመረጃ ቴክኖሎጂ ሥራዎችን ለህብረተሰቡ በአግባቡ በማቅረብ፣ በመጠቀምና በማስፋፋት የክልሉንና የአገሩን የተወዳዳሪነት አቅም እና በቴክኖሎጂ የዳበረ የሥራ ሥርዓት መፍጠር።';
                    $valuesAmharic = [
                        'በጎ ሕሊናና ቅን ልቦና',
                        'የሥራ ፍቅርና ትጋት',
                        'ፈጠራን፣ አስተሳሰብንና ምናባዊ ጉዞን ማክበር',
                        'ለለውጥ አብሮ መሥራት',
                        'ስኬታችንም ሆነ ውድቀታችን የጋራችን ነው',
                        'ችግር ፈቺነት',
                        'ለመረጃና ለመማር ከፍተኛ ጉጉት',
                        'ለትውልድ የሚተላለፍ መሠረት መገንባት',
                        'ቀጣይነት ያለው ማሻሻልና ውጤታማ ሥራ',
                    ];
                    $valuesEnglish = [
                        'Good conscience and integrity',
                        'Love for work and dedication',
                        'Creativity, critical thinking, and imagination',
                        'Working together for change',
                        'Our successes and failures are shared',
                        'Problem-solving',
                        'Passion for information and continuous learning',
                        'Building a foundation for future generations',
                        'Continuous improvement and effective practice',
                    ];
                    $visionEnglish = 'By 2030, we aim to build the balanced and effective capacity to rapidly learn, develop, create, adapt, and use information technologies.';
                    $missionEnglish = 'To properly provide, utilize, and expand science and information technology activities that contribute significantly to the economic development of the information society, strengthen regional and national competitiveness, and create technology-driven work systems.';
                ?>
                <section class="about-detail-section">
                    <h2 class="section-title mb-4"><?= $isAmharic ? 'ራዕይ፣ ተልዕኮ እና ዋና እሴቶች' : 'Vision, Mission, and Core Values' ?></h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <article class="mission-vision-card mission-vision-card-vision card h-100 p-4 border-0 shadow-sm rounded-4 bg-white">
                                <h3 class="mission-vision-title h5 fw-bold text-navy"><?= $isAmharic ? 'ራዕያችን' : 'Our Vision' ?></h3>
                                <p class="mission-vision-copy text-muted small mb-0"><?= htmlspecialchars($isAmharic ? $visionAmharic : $visionEnglish, ENT_QUOTES, 'UTF-8') ?></p>
                            </article>
                        </div>
                        <div class="col-md-6">
                            <article class="mission-vision-card mission-vision-card-mission card h-100 p-4 border-0 shadow-sm rounded-4 bg-white">
                                <h3 class="mission-vision-title h5 fw-bold text-navy"><?= $isAmharic ? 'ተልዕኮአችን' : 'Our Mission' ?></h3>
                                <p class="mission-vision-copy text-muted small mb-0"><?= htmlspecialchars($isAmharic ? $missionAmharic : $missionEnglish, ENT_QUOTES, 'UTF-8') ?></p>
                            </article>
                        </div>
                    </div>
                    <article class="core-values-card card border-0 bg-white mt-4">
                        <h3 class="mission-vision-title h5 fw-bold text-navy mb-3"><?= $isAmharic ? 'ዋና እሴቶቻችን' : 'Core Values' ?></h3>
                        <div class="core-values-grid">
                            <?php foreach ($isAmharic ? $valuesAmharic : $valuesEnglish as $value): ?>
                                <article class="core-value-item">
                                    <span><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></span>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </article>
                </section>
            <?php else: ?>
                <section class="about-detail-section about-alignment-section">
                    <h2 class="section-title mb-4">National and Regional Institutional Alignment</h2>
                    <div class="alignment-card-grid">
                        <article class="about-detail-card card border-0 shadow-sm p-3 rounded-4 bg-light">
                            <h2 class="h6 fw-bold text-navy mb-2">Konso Zone Innovation Technology Office</h2>
                            <p class="about-reading-copy text-muted small mb-2">
                                Zonal coordination connects regional priorities with planning and implementation across Konso Zone. The Konso Zone Innovation Technology Office works with relevant zonal and regional partners to adapt innovation, technology transfer, digital development, and capacity-building priorities to local needs.
                            </p>
                        </article>
                        <article class="about-detail-card card border-0 shadow-sm p-3 rounded-4 bg-light">
                            <h2 class="h6 fw-bold text-primary mb-2">South Ethiopia Regional State Alignment</h2>
                            <p class="about-reading-copy text-muted small mb-2">
                                <?= nl2br(htmlspecialchars($profile['regional_alignment_text'] ?? 'The woreda office aligns its planning and implementation with the priorities of the South Ethiopia Regional State Bureau of Innovation and Technology, adapting regional innovation, digital transformation, technology transfer, and capacity-building directives to local needs in Konso Zone.', ENT_QUOTES, 'UTF-8')) ?>
                            </p>
                            <a href="<?= REGIONAL_BUREAU_URL ?>" target="_blank" rel="noopener" class="small fw-bold text-primary">
                                Visit the South Ethiopia Innovation Bureau Website <span aria-hidden="true">&rarr;</span>
                            </a>
                        </article>
                        <article class="about-detail-card card border-0 shadow-sm p-3 rounded-4 bg-light">
                            <h2 class="h6 fw-bold text-navy mb-2">Federal Ministry of Innovation and Technology Alignment</h2>
                            <p class="about-reading-copy text-muted small mb-2">
                                <?= nl2br(htmlspecialchars($profile['national_mint_alignment_text'] ?? 'The office follows federal innovation and technology policies, including MInT strategies for research and development, digital transformation, innovation incubation, intellectual property, and technology transfer. Local projects are aligned with measurable national development priorities.', ENT_QUOTES, 'UTF-8')) ?>
                            </p>
                            <a href="<?= NATIONAL_MINT_URL ?>" target="_blank" rel="noopener" class="small fw-bold text-primary">
                                Visit Ministry of Innovation and Technology Website
                            </a>
                        </article>
                    </div>
                    <section class="alignment-structure-section" aria-labelledby="alignment-structure-heading">
                        <h2 id="alignment-structure-heading" class="section-title mb-3">Institutional Alignment Structure</h2>
                        <p class="about-reading-copy text-muted">
                            A compact view of innovation and technology coordination from national priorities to local service delivery.
                        </p>
                        <div class="alignment-structure-flow">
                            <article class="alignment-structure-level">
                                <span>Federal level</span>
                                <h3>Ministry of Innovation and Technology (MInT)</h3>
                            </article>
                            <span class="alignment-structure-connector" aria-hidden="true"><i class="bi bi-arrow-down"></i></span>
                            <article class="alignment-structure-level">
                                <span>Regional level</span>
                                <h3>South Ethiopia Regional State Bureau of Innovation and Technology</h3>
                            </article>
                            <span class="alignment-structure-connector" aria-hidden="true"><i class="bi bi-arrow-down"></i></span>
                            <article class="alignment-structure-level">
                                <span>Zonal level</span>
                                <h3>Konso Zone Innovation Technology Office</h3>
                            </article>
                        </div>
                        <span class="alignment-structure-connector alignment-branch-connector" aria-hidden="true"><i class="bi bi-arrow-down"></i></span>
                        <div class="alignment-woreda-branch" aria-label="Woreda and town Innovation and Technology offices">
                            <span class="alignment-branch-trunk" aria-hidden="true"></span>
                            <div class="alignment-woreda-offices">
                                <article><span>Town administration</span><h3>Karat Town</h3></article>
                                <article><span>Woreda office</span><h3>Karat Zuria</h3></article>
                                <article><span>Woreda office</span><h3>Kena</h3></article>
                                <article><span>Woreda office</span><h3>Zegen Zuria</h3></article>
                                <article><span>Woreda office</span><h3>Kolme</h3></article>
                            </div>
                        </div>
                        <p class="alignment-structure-note small text-muted mb-0">
                            The diagram shows coordination and policy alignment across levels; it does not define administrative reporting relationships.
                        </p>
                    </section>
                </section>
            <?php endif; ?>
    </div>

    <?php if ($aboutSection === 'history'): ?>
    <section class="about-support-grid about-organization-chart-grid row g-3 mt-0">
        <div class="col-12">
            <div class="about-detail-card about-organization-chart-card card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <span class="about-support-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
                <h2 class="h5 fw-bold text-navy mb-3"><?= $isAmharic ? 'የድርጅቱ መዋቅር' : 'Organizational Structure' ?></h2>
                <?php
                $structureHead = $isAmharic ? 'የጽ/ቤት ኃላፊ' : 'Head of Office';
                $structureDirectoratePositions = require __DIR__ . '/directorate_positions.php';
                $structureItems = $isAmharic
                    ? [
                        'የሶፍትዌርና ድረ ገጽ ልማትና አስተዳደር ዳይሬክቶሬት',
                        'የኢኮቴ መሠረተ ልማት ዝርጋታና አስተዳደር ዳይሬክቶሬት',
                        'የሳይንስና ቴክኖሎጂ ፈጠራ ድጋፍ፣ ክትትልና አቅም ግንባታ ዳይሬክቶሬት',
                        'የሰው ሀብት አስተዳደርና ልማት ዳይሬክቶሬት',
                        'የልማት እቅድና በጀት ዝግጅት አስተዳደር ዳይሬክቶሬት',
                        'የሪከርድና ማህደር አስተዳደር አገልግሎት',
                    ]
                    : [
                        'Software and Web Development and Administration Directorate',
                        'ICT Infrastructure Development and Management Directorate',
                        'Science and Technology Innovation Support, Monitoring and Capacity Building Directorate',
                        'Human Resources Development Directorate',
                        'Development Planning and Budget Preparation Management Directorate',
                        'Record and Archive Management Service',
                    ];
                $structureExpertLists = [
                    [
                        [$structureDirectoratePositions['Software and Web Development and Administration Directorate'][0], 'ዌብሳይት አድሚኒስተር ባለሙያ III'],
                        [$structureDirectoratePositions['Software and Web Development and Administration Directorate'][1], 'ሶፍትዌር ዴቨሎፐር ባለሙያ III'],
                        [$structureDirectoratePositions['Software and Web Development and Administration Directorate'][2], 'የመገናኛና ኢንፎርሜሽን ቴክኖሎጂ ባለሙያ III'],
                    ],
                    [
                        [$structureDirectoratePositions['ICT Infrastructure Development and Management Directorate'][0], 'የቪድዮ ኮንፍራስ ባለሙያ III'],
                        [$structureDirectoratePositions['ICT Infrastructure Development and Management Directorate'][1], 'የመገናኛና ኢንፎርሜሽን ቴክኖሎጂ ባለሙያ III'],
                        [$structureDirectoratePositions['ICT Infrastructure Development and Management Directorate'][2], 'የኔትወርክ አስተዳዳሪ III'],
                        [$structureDirectoratePositions['ICT Infrastructure Development and Management Directorate'][3], 'ኮምፒዩተር ጥገና ባለሙያ III'],
                    ],
                    [
                        [$structureDirectoratePositions['Science and Technology Innovation Support, Monitoring and Capacity Building Directorate'][0], 'የአእምሮአዊ ንብረት ቴክኖሎጂ ሽግግር ማበረታቻ፣ ምክርና ድጋፍ ባለሙያ III'],
                        [$structureDirectoratePositions['Science and Technology Innovation Support, Monitoring and Capacity Building Directorate'][1], 'የሳይንስና ቴክኖሎጂ የሰው ኃይልና ተቋማት አቅም ግንባታ ባለሙያ III'],
                    ],
                    [
                        [$structureDirectoratePositions['Human Resources Development Directorate'][0], 'የሰዉ ሀብት አስተዳደርና ልማት ቡድን መሪ'],
                        [$structureDirectoratePositions['Human Resources Development Directorate'][1], 'የሰዉ ሀብት አስተዳደርና ልማት ባለሙያ III'],
                    ],
                    [
                        [$structureDirectoratePositions['Development Planning and Budget Preparation Management Directorate'][0], 'የእቅድና በጀት ዝግጅት ክትትልና ግምገማ ባለሙያ III'],
                    ],
                    [
                        [$structureDirectoratePositions['Record and Archive Management Service'][0], 'የሪከርድና ማህደር ስራ አመራር አገ/ኃላፊ'],
                        [$structureDirectoratePositions['Record and Archive Management Service'][1], 'የሪከርድና ማህደር ሠራተኛ III'],
                    ],
                ];
                $structureDirectorateLinks = [
                    ['unit' => 'software-development', 'section' => 'organizational-structure'],
                    ['unit' => 'ict-infrastructure', 'section' => 'ict-expert-structure'],
                    ['unit' => 'innovation-support', 'section' => 'generic-expert-structure'],
                    ['unit' => 'human-resources', 'section' => 'generic-expert-structure'],
                    ['unit' => 'planning-budget', 'section' => 'generic-expert-structure'],
                    ['unit' => 'records-archives', 'section' => 'generic-expert-structure'],
                ];
                ?>
                <div class="organization-chart" aria-label="<?= $isAmharic ? 'የድርጅቱ ተዋረዳዊ መዋቅር' : 'Department organizational chart' ?>">
                    <div class="organization-chart-head">
                        <?= htmlspecialchars($structureHead, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div class="organization-chart-branch">
                        <?php foreach ($structureItems as $structureIndex => $structureItem): ?>
                            <div class="organization-chart-node">
                                <div class="organization-structure-item"><?= htmlspecialchars($structureItem, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="organization-chart-expert">
                                    <ul class="organization-chart-expert-list">
                                        <?php foreach ($structureExpertLists[$structureIndex] as [$expertName, $expertNameAm]): ?>
                                            <li><?= htmlspecialchars($isAmharic ? $expertNameAm : $expertName, ENT_QUOTES, 'UTF-8') ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <a class="organization-chart-expert-link" href="<?= htmlspecialchars(BASE_URL . 'directorates.php?unit=' . $structureDirectorateLinks[$structureIndex]['unit'] . '#' . $structureDirectorateLinks[$structureIndex]['section'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= $isAmharic ? 'የባለሙያዎችን ኃላፊነት ይመልከቱ' : 'View responsibilities' ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php elseif ($aboutSection === 'alignment'): ?>
    <section class="about-alignment-support" aria-label="Institutional alignment support"></section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/footer.php'; ?>
