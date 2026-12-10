<?php
/**
 * Local, offline language selection and Amharic copy for public and admin pages.
 */

if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['en', 'am'], true)) {
    $_SESSION['site_language'] = $_GET['lang'];
}

function siteLanguage(): string
{
    return ($_SESSION['site_language'] ?? 'en') === 'am' ? 'am' : 'en';
}

function siteLanguageUrl(string $language): string
{
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $parts = parse_url($requestUri);
    $query = [];
    parse_str($parts['query'] ?? '', $query);
    $query['lang'] = $language;

    return ($parts['path'] ?? '/') . '?' . http_build_query($query);
}

function siteAmharicCopy(): array
{
    static $translations = null;
    if ($translations !== null) {
        return $translations;
    }

    $translations = [
        'Home' => 'መነሻ',
        'About Us' => 'ስለ እኛ',
        'History' => 'ታሪክ',
        'Mission and Vision' => 'ተልዕኮ እና ራዕይ',
        'MInT Alignment' => 'ከኢኖቬሽን እና ቴክኖሎጂ ሚኒስቴር ጋር ያለ ትስስር',
        'Experts' => 'ባለሙያዎች',
        'Services' => 'አገልግሎቶች',
        'ICT Technical Services' => 'የአይሲቲ ቴክኒካዊ አገልግሎቶች',
        'Digital Development and Innovation' => 'ዲጂታል ልማት እና ፈጠራ',
        'Training and Capacity Building' => 'ስልጠና እና አቅም ግንባታ',
        'Specific Digital Support' => 'የዲጂታል ድጋፍ',
        'All Services' => 'ሁሉም አገልግሎቶች',
        'Services and Support Areas' => 'የአገልግሎት እና የድጋፍ ዘርፎች',
        'With Us' => 'ከእኛ ጋር',
        'Sectors' => 'ዘርፎች',
        'Collaboration Work' => 'የትብብር ሥራ',
        'Woreda Office' => 'የወረዳ ጽሕፈት ቤት',
        'Zone Department' => 'የዞን ጽ/ቤት',
        'Research Development Overview' => 'የምርምር ልማት አጠቃላይ እይታ',
        'Research Development' => 'የምርምር ልማት',
        'Innovation development' => 'የፈጠራ ልማት',
        'Innovation Development' => 'የፈጠራ ልማት',
        'Technology Development and Transfer' => 'የቴክኖሎጂ ልማት እና ሽግግር',
        'Directorates' => 'ዳይሬክቶሬቶች',
        'Information Communication Technology' => 'የመረጃ እና ተግባቦት ቴክኖሎጂ',
        'Innovation Technology' => 'ፈጠራ እና ቴክኖሎጂ',
        'All Directorates' => 'ሁሉም ዳይሬክቶሬቶች',
        'Latest' => 'የቅርብ ጊዜ',
        'Latest Updates' => 'የቅርብ ጊዜ ዜናዎች',
        'Office Updates' => 'የቢሮ ዜናዎች',
        'News' => 'ዜና',
        'Gallery' => 'ማዕከለ ስዕላት',
        'Announcement' => 'ማስታወቂያ',
        'Vacancy' => 'የሥራ ማስታወቂያ',
        'Contact Us' => 'ያግኙን',
        'Admin Login' => 'የአስተዳዳሪ መግቢያ',
        'Available languages' => 'የሚገኙ ቋንቋዎች',
        'Choose page language' => 'የገጽ ቋንቋ ይምረጡ',
        'News, announcements, and gallery posts published by the office.' => 'በቢሮው የታተሙ ዜናዎች፣ ማስታወቂያዎች እና የምስል ማዕከለ ስዕላት ይዘቶች።',
        'No posts have been published yet' => 'እስካሁን ምንም ልጥፍ አልታተመም',
        'News, announcements, and gallery posts will appear here after an administrator publishes them.' => 'አስተዳዳሪው ካተመ በኋላ ዜናዎች፣ ማስታወቂያዎች እና የምስል ማዕከለ ስዕላት ይዘቶች እዚህ ይታያሉ።',
        'Information Dispatch' => 'የመረጃ ስርጭት',
        'News and Office Activities' => 'ዜናዎች እና የቢሮ እንቅስቃሴዎች',
        'Official bulletins, exhibitions, training schedules, and institutional announcements from Konso Zone.' => 'ከኮንሶ ዞን የተሰጡ ይፋዊ ዜናዎች፣ ኤግዚቢሽኖች፣ የስልጠና መርሃ ግብሮች እና የተቋም ማስታወቂያዎች።',
        'No news posts have been published yet' => 'እስካሁን ምንም የዜና ልጥፍ አልታተመም',
        'News and office activity updates will appear here after they are published by an administrator.' => 'አስተዳዳሪው ካተመ በኋላ የዜና እና የቢሮ እንቅስቃሴ ዝማኔዎች እዚህ ይታያሉ።',
        'Visual Documentation' => 'የምስል ሰነዶች',
        'Photo and Video Gallery' => 'የፎቶ እና ቪዲዮ ማዕከለ ስዕላት',
        'Documenting technology demonstrations, exhibitions, trainings, and field deployments across Konso Zone.' => 'በኮንሶ ዞን የቴክኖሎጂ ማሳያዎችን፣ ኤግዚቢሽኖችን፣ ስልጠናዎችን እና የመስክ ስራዎችን የሚያሳዩ ምስሎች።',
        'No gallery posts have been published yet' => 'እስካሁን ምንም የምስል ማዕከለ ስዕላት ልጥፍ አልታተመም',
        'Photos and videos will appear here after they are published by an administrator.' => 'አስተዳዳሪው ካተመ በኋላ ፎቶዎች እና ቪዲዮዎች እዚህ ይታያሉ።',
        'Official Notices' => 'ይፋዊ ማስታወቂያዎች',
        'Office Announcements' => 'የቢሮ ማስታወቂያዎች',
        'Official notices and announcements published by the Konso Zone Innovation Technology Office.' => 'በኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት የታተሙ ይፋዊ ማስታወቂያዎች።',
        'No announcements have been published yet' => 'እስካሁን ምንም ማስታወቂያ አልታተመም',
        'Official announcements will appear here after they are published by an administrator.' => 'አስተዳዳሪው ካተመ በኋላ ይፋዊ ማስታወቂያዎች እዚህ ይታያሉ።',
        'Civil Service Employment' => 'የሲቪል ሰርቪስ ሥራ',
        'Job Vacancies and Internships' => 'የሥራ እድሎች እና የልምምድ ፕሮግራሞች',
        'Employment and internship notices from the office.' => 'ከቢሮው የሚወጡ የሥራ እና የልምምድ ማስታወቂያዎች።',
        'No vacancies are currently published' => 'በአሁኑ ጊዜ የታተመ የሥራ ማስታወቂያ የለም',
        'Vacancy notices will appear here when published by the office.' => 'በቢሮው ሲታተሙ የሥራ ማስታወቂያዎች እዚህ ይታያሉ።',
        'Institutional Profile' => 'የተቋሙ መገለጫ',
        'About Our Organization' => 'ስለ ድርጅታችን',
        'Decentralized Science, Innovation, and Digital Development across Konso Zone.' => 'በኮንሶ ዞን ሙሉ የሳይንስ፣ የፈጠራ እና የዲጂታል ልማት ስራዎች።',
        'History and Context' => 'ታሪክ እና አውድ',
        'Background and Establishment' => 'ዳራ እና መመስረት',
        'Establishment and Statutory Responsibilities' => 'መመስረት እና ህጋዊ ኃላፊነቶች',
        'The Konso Zone Innovation Technology Office is responsible for institutionalizing scientific progress, digital transformation, appropriate technology adaptation, ICT infrastructure, and local innovation across Konso Zone.' => 'ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት በኮንሶ ዞን ሙሉ ሳይንሳዊ እድገትን፣ ዲጂታል ሽግግርን፣ ተስማሚ ቴክኖሎጂዎችን፣ የአይሲቲ መሠረተ ልማትን እና የአካባቢ ፈጠራን የማስፈጸም ኃላፊነት አለበት።',
        'Under the decentralization framework of South Ethiopia Regional State, the Konso Zone Innovation Technology Office is officially mandated to:' => 'በደቡብ ኢትዮጵያ ክልላዊ መንግሥት የስልጣን ማዕከል ማስፋፋት ማዕቀፍ መሠረት ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት በይፋ የሚከተሉት ኃላፊነቶች ተሰጥቶታል፦',
        '- Formulate and execute local science, technology, and digital action plans.' => '- የአካባቢ ሳይንስ፣ ቴክኖሎጂ እና ዲጂታል የስራ ዕቅዶችን ማዘጋጀት እና መፈጸም።',
        '- Supervise and maintain woreda-level government ICT infrastructure and information systems.' => '- የወረዳ ደረጃ የመንግሥት የአይሲቲ መሠረተ ልማትን እና የመረጃ ስርዓቶችን መቆጣጠር እና መጠበቅ።',
        '- Identify, verify, and support grassroots inventors, artisans, and youth technology clubs.' => '- የህዝብ ደረጃ ፈጣሪዎችን፣ የእጅ ሙያ ባለሙያዎችን እና የወጣቶች ቴክኖሎጂ ክለቦችን መለየት፣ ማረጋገጥ እና መደገፍ።',
        '- Adapt and transfer appropriate renewable energy, agro-processing, and water-conserving technologies.' => '- ተስማሚ ታዳሽ ኃይል፣ የግብርና ምርት ማቀነባበሪያ እና ውሃ ቆጣቢ ቴክኖሎጂዎችን ማላመድ እና ማስተላለፍ።',
        '- Provide digital training to civil servants, educators, students, and agricultural extension workers.' => '- ለመንግሥት ሰራተኞች፣ ለአስተማሪዎች፣ ለተማሪዎች እና ለግብርና ልማት ሰራተኞች ዲጂታል ስልጠና መስጠት።',
        '- Enforce e-government standards and institutional cybersecurity protocols.' => '- የኢ-መንግሥት ደረጃዎችን እና ተቋማዊ የሳይበር ደህንነት ስርዓቶችን ማስፈጸም።',
        'Strategic Foundation' => 'ስትራቴጂያዊ መሠረት',
        'Vision, Mission and Core Values' => 'ራዕይ፣ ተልዕኮ እና ዋና እሴቶች',
        'Our Vision' => 'ራዕያችን',
        'To see Konso Zone transformed into an innovation-driven, digitally empowered, and technologically advanced community that maximizes local resources and indigenous knowledge for sustainable development by 2035.' => 'እስከ 2035 ድረስ ኮንሶ ዞን ለዘላቂ ልማት የአካባቢ ሀብቶችን እና ባህላዊ እውቀትን በከፍተኛ ደረጃ የምትጠቀም፣ በፈጠራ የምትመራ፣ በዲጂታል አቅም የተጎለበተች እና በቴክኖሎጂ የዳበረች ማህበረሰብ ሆና ማየት።',
        'Our Mission' => 'ተልዕኮአችን',
        'To foster, adapt, and deploy scientific, digital, and engineering technologies, build youth and institutional capacity, modernise public administration through e-governance, and support local inventors to solve grassroots agricultural, ecological, and socio-economic challenges.' => 'ሳይንሳዊ፣ ዲጂታል እና የምህንድስና ቴክኖሎጂዎችን ማሳደግ፣ ማላመድ እና መተግበር፤ የወጣቶችን እና የተቋማትን አቅም መገንባት፤ በኢ-መንግሥት የህዝብ አስተዳደርን ማዘመን፤ እንዲሁም የአካባቢ ፈጣሪዎችን በመደገፍ የግብርና፣ የአካባቢ ጥበቃ እና ማህበራዊ-ኢኮኖሚያዊ ችግሮችን መፍታት።',
        'Core Values' => 'ዋና እሴቶች',
        '• Innovation and Creativity' => '• ፈጠራ እና ፈጠራዊነት',
        '• Integrity and Accountability' => '• ታማኝነት እና ተጠያቂነት',
        '• Inclusiveness and Community-First Focus' => '• አካታችነት እና ማህበረሰብን ቅድሚያ መስጠት',
        '• Scientific Excellence and Evidence-Based Action' => '• ሳይንሳዊ ብቃት እና በማስረጃ የተመሰረተ ተግባር',
        '• Respect for Indigenous Knowledge and Heritage' => '• ለባህላዊ እውቀት እና ቅርስ ክብር መስጠት',
        '• Collaborative Partnerships' => '• በትብብር የተመሰረቱ አጋርነቶች',
        'Strategic Integration' => 'ስትራቴጂያዊ ትስስር',
        'National and Regional Institutional Alignment' => 'ብሔራዊ እና ክልላዊ ተቋማዊ ትስስር',
        'The woreda office aligns its planning and implementation with the priorities of the South Ethiopia Regional State Bureau of Innovation and Technology. It adapts regional innovation, digital transformation, technology transfer, and capacity-building directives to the local needs of Konso Zone.' => 'የወረዳው ጽ/ቤት የእቅድ ማውጣትና አፈጻጸም ሥራውን ከደቡብ ኢትዮጵያ ክልላዊ ኢኖቬሽንና ቴክኖሎጂ ቢሮ ቅድሚያዎች ጋር ያስማማል። የክልል ፈጠራ፣ ዲጂታል ሽግግር፣ ቴክኖሎጂ ማስተላለፍና አቅም ግንባታ መመሪያዎችን ከኮንሶ ዞን የአካባቢ ፍላጎቶች ጋር ያጣጣማል።',
        'The office follows federal innovation and technology policies, including MInT strategies for research and development, digital transformation, innovation incubation, intellectual property, and technology transfer. Local projects are aligned with measurable national development priorities.' => 'ጽ/ቤቱ የምርምርና ልማት፣ ዲጂታል ሽግግር፣ የፈጠራ ማጣበቂያ፣ የአእምሮ ንብረትና ቴክኖሎጂ ማስተላለፍ የMInT ስትራቴጂዎችን ጨምሮ የፌዴራል ኢኖቬሽንና ቴክኖሎጂ ፖሊሲዎችን ይከተላል። የአካባቢ ፕሮጀክቶች ከሚለኩ የብሔራዊ ልማት ቅድሚያዎች ጋር ይስማማሉ።',
        'Organizational Structure' => 'የድርጅቱ መዋቅር',
        'Office Head' => 'የቢሮ ኃላፊ',
        'Executive Leadership' => 'አስፈጻሚ አመራር',
        'ICT Infrastructure and Software Division' => 'የአይሲቲ መሠረተ ልማት እና ሶፍትዌር ክፍል',
        'Technology Transfer and Prototyping Division' => 'የቴክኖሎጂ ሽግግር እና ቅድመ ሞዴል ክፍል',
        'Emerging Tech and Renewable Energy Desk' => 'የአዳዲስ ቴክኖሎጂ እና ታዳሽ ኃይል ክፍል',
        'Capacity Building and Community Outreach' => 'አቅም ግንባታ እና የማህበረሰብ ተሳትፎ',
        'Kebele Digital Focal Points (18 Kebeles)' => 'የቀበሌ ዲጂታል ተጠሪዎች (18 ቀበሌዎች)',
        'Request Technical Support' => 'የቴክኒክ ድጋፍ ይጠይቁ',
        'Sector offices, health centers, schools, and citizens can submit formal technology assistance requests online.' => 'የዘርፍ ጽሕፈት ቤቶች፣ የጤና ማዕከላት፣ ትምህርት ቤቶች እና ዜጎች ይፋዊ የቴክኖሎጂ ድጋፍ ጥያቄዎችን በመስመር ላይ ማቅረብ ይችላሉ።',
        'Submit Request Form' => 'የጥያቄ ቅጹን ያስገቡ',
        'ICT, Innovation and Capacity-Building Services' => 'የአይሲቲ፣ የፈጠራ እና የአቅም ግንባታ አገልግሎቶች',
        'Practical support for institutional software and websites, ICT infrastructure, local innovation, technology transfer, and digital skills development.' => 'ለተቋማዊ ሶፍትዌርና ድረ ገጾች፣ ለአይሲቲ መሠረተ ልማት፣ ለአካባቢ ፈጠራ፣ ለቴክኖሎጂ ሽግግር እና ለዲጂታል ክህሎት ልማት ተግባራዊ ድጋፍ።',
        'Office Services' => 'የቢሮ አገልግሎቶች',
        'All Service Areas' => 'ሁሉም የአገልግሎት ዘርፎች',
        'Key Benefits:' => 'ዋና ጥቅሞች፦',
        'Timing:' => 'የጊዜ ሰሌዳ፦',
        'Request This Service' => 'ይህን አገልግሎት ይጠይቁ',
        'Submit Request' => 'ጥያቄ ያስገቡ',
        'Projects and Achievements' => 'ፕሮጀክቶች እና ስኬቶች',
        'Impact and Milestones' => 'ተፅዕኖ እና እመርታዎች',
        'All Project Types' => 'ሁሉም የፕሮጀክት ዓይነቶች',
        'Implementation Progress' => 'የትግበራ እድገት',
        'Objectives:' => 'ዓላማዎች፦',
        'Key Results and Impact:' => 'ዋና ውጤቶች እና ተፅዕኖ፦',
        'No projects match this selection' => 'ከዚህ ምርጫ ጋር የሚዛመድ ፕሮጀክት የለም',
        'View all projects' => 'ሁሉንም ፕሮጀክቶች ይመልከቱ',
        'Our Experts and Professional Team' => 'ባለሙያዎቻችን እና የሙያ ቡድናችን',
        'Human Resource Capacity' => 'የሰው ኃይል አቅም',
        'View all experts' => 'ሁሉንም ባለሙያዎች ይመልከቱ',
        'Professional Biography' => 'የሙያ የሕይወት ታሪክ',
        'Specialization' => 'ሙያዊ ስፔሻላይዜሽን',
        'Research Interests' => 'የምርምር ፍላጎቶች',
        'Education:' => 'ትምህርት፦',
        'Certifications:' => 'የምስክር ወረቀቶች፦',
        'Institutional Inquiries' => 'የተቋማዊ ጥያቄዎች',
        'Office Address' => 'የቢሮ አድራሻ',
        'Connect on Social Media' => 'በማህበራዊ ሚዲያ ይገናኙ',
        'Send Message' => 'መልዕክት ይላኩ',
        'Message Content' => 'የመልዕክት ይዘት',
        'Official Bulletin' => 'ይፋዊ የዜና ማስታወቂያ',
        'Official Announcement' => 'ይፋዊ ማስታወቂያ',
        'All Experts' => 'ሁሉም ባለሙያዎች',
        'Explore' => 'ያስሱ',
        'Lead:' => 'መሪ፦',
        'All Categories' => 'ሁሉም ምድቦች',
        'Submit a new request' => 'አዲስ ጥያቄ ያስገቡ',
        'Need support?' => 'ድጋፍ ይፈልጋሉ?',
        'Sectors and Divisions' => 'ዘርፎች እና ክፍሎች',
        'Office Directorates and Units' => 'የቢሮው ዳይሬክቶሬቶች እና ክፍሎች',
        'Explore the teams and services that support technology, institutional operations, planning, and records management.' => 'ለቴክኖሎጂ፣ ለተቋማዊ ሥራዎች፣ ለዕቅድ እና ለመዝገብ አያያዝ ድጋፍ የሚሰጡ ቡድኖችንና አገልግሎቶችን ይመልከቱ።',
        'Explore this office unit' => 'ይህንን የቢሮ ክፍል ይመልከቱ',
        'The Konso Zone Innovation Technology Office works with public institutions and communities to apply science and technology to local needs. Its work includes ICT infrastructure and technical support, software and digital services, innovation and technology transfer, applied research, and digital-skills development. Support is coordinated with relevant institutions and partners according to the Office’s mandate and available capacity.' => 'ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት ሳይንስንና ቴክኖሎጂን ለአካባቢው ፍላጎቶች ለመተግበር ከመንግሥት ተቋማትና ከማህበረሰቡ ጋር ይሰራል። ሥራዎቹ የአይሲቲ መሠረተ ልማትና ቴክኒካዊ ድጋፍ፣ ሶፍትዌርና ዲጂታል አገልግሎቶች፣ ፈጠራና የቴክኖሎጂ ሽግግር፣ ተግባራዊ ምርምር እና የዲጂታል ክህሎት ልማትን ያካትታሉ።',
        'Supports software systems, web platforms, digital administration, communication, and information technology services.' => 'የሶፍትዌር ስርዓቶችን፣ የድረ ገጽ መድረኮችን፣ ዲጂታል አስተዳደርን፣ ግንኙነትን እና የኢንፎርሜሽን ቴክኖሎጂ አገልግሎቶችን ይደግፋል።',
        'Plans and manages communication infrastructure, ICT networks, computer equipment, and technical support.' => 'የመገናኛ መሠረተ ልማትን፣ የአይሲቲ ኔትወርኮችን፣ የኮምፒውተር መሣሪያዎችን እና ቴክኒካዊ ድጋፍን ያቅዳል፣ ያስተዳድራል።',
        'Supports innovation, technology transfer, monitoring, and institutional and human capacity development.' => 'ፈጠራን፣ የቴክኖሎጂ ሽግግርን፣ ክትትልን እና የተቋማዊና የሰው ኃይል አቅም ልማትን ይደግፋል።',
        'Provides executive office leadership and secretarial and administrative support.' => 'የቢሮ አመራርን እና የጽሕፈትና የአስተዳደር ድጋፍን ይሰጣል።',
        'Manages human resource development, organizational capacity, and staff development activities.' => 'የሰው ኃይል ልማትን፣ የድርጅት አቅምን እና የሠራተኞች ልማት ተግባራትን ያስተዳድራል።',
        'Coordinates development planning, budget preparation, monitoring, and evaluation.' => 'የልማት ዕቅድ፣ የበጀት ዝግጅት፣ ክትትል እና ግምገማን ያስተባብራል።',
        'Maintains records and archives, controls official document management, and provides records services.' => 'መዝገቦችንና ማህደሮችን ያስቀምጣል፣ የይፋዊ ሰነዶች አያያዝን ይቆጣጠራል እና የመዝገብ አገልግሎት ይሰጣል።',
        'Featured Services' => 'ተለይተው የቀረቡ አገልግሎቶች',
        'Featured Technologies' => 'ተለይተው የቀረቡ ቴክኖሎጂዎች',
        'Explore All 7 Directorates and Services' => 'ሁሉንም 7 ዳይሬክቶሬቶችና አገልግሎቶች ይመልከቱ',
        'Konso Zone' => 'ኮንሶ ዞን',
        'Welcome to the official digital portal of the Konso Zone Innovation Technology Office. In an era marked by rapid technological transformation, we are dedicated to empowering local communities, youth, farmers, and government institutions with modernized digital tools, indigenous technology enhancements, and sustainable engineering innovations.' => 'ወደ ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት ይፋዊ ዲጂታል ፖርታል እንኳን በደህና መጡ። በፈጣን የቴክኖሎጂ ለውጥ በሚታይበት ዘመን፣ አካባቢያዊ ማህበረሰቦችን፣ ወጣቶችን፣ ገበሬዎችን እና የመንግሥት ተቋማትን በዘመናዊ ዲጂታል መሳሪያዎች፣ በባህላዊ ቴክኖሎጂ ማሻሻያዎች እና በዘላቂ የምህንድስና ፈጠራዎች ለማብቃት ቁርጠኛ ነን።',
        'Institutional Website and Web Application Development' => 'ተቋማዊ ድረ ገጽ እና የድረ ገጽ መተግበሪያ ልማት',
        'Custom responsive web platforms, portals, and database systems built for woreda sector offices and local institutions.' => 'ለወረዳ ዘርፍ ጽሕፈት ቤቶች እና ለአካባቢ ተቋማት የሚገነቡ ተስማሚ ድረ ገጾች፣ ፖርታሎች እና የዳታቤዝ ስርዓቶች።',
        'Computer and Hardware Maintenance and Troubleshooting' => 'የኮምፒውተር እና ሃርድዌር ጥገና እና ችግር መፍታት',
        'Comprehensive diagnostic, repair, operating system configuration, virus cleanup, and preventive maintenance for IT equipment.' => 'ለአይቲ መሳሪያዎች ሙሉ ምርመራ፣ ጥገና፣ የኦፕሬቲንግ ሲስተም ማዋቀር፣ ቫይረስ ማጽዳት እና መከላከያ ጥገና።',
        'Network Infrastructure Design, Installation and Security' => 'የኔትወርክ መሠረተ ልማት ዲዛይን፣ ተከላ እና ደህንነት',
        'Structured LAN cabling, secure Wi-Fi deployment, router configuration, firewall hardening, and inter-office intranet links.' => 'የLAN ኬብል ስራ፣ ደህንነቱ የተጠበቀ Wi-Fi ተከላ፣ ራውተር ማዋቀር፣ ፋየርዎል ማጠናከር እና በጽሕፈት ቤቶች መካከል የኢንትራኔት ግንኙነቶች።',
        'Solar-Powered Micro-Drip Irrigation for Konso Terrace Farming' => 'ለኮንሶ እርከን እርሻ በፀሐይ ኃይል የሚሰራ ማይክሮ ጠብታ መስኖ',
        'An innovative, low-cost solar-driven drip irrigation system customized for Konso UNESCO terraced landscapes.' => 'ለኮንሶ UNESCO እርከን እርሻ ተስማሚ የሆነ፣ ፈጠራዊ እና ዝቅተኛ ወጪ ያለው በፀሐይ ኃይል የሚሰራ የጠብታ መስኖ ስርዓት።',
        'Konso Zone Kebele Digital Civil Registration and E-Service System' => 'የኮንሶ ዞን ቀበሌ ዲጂታል የሲቪል ምዝገባ እና ኢ-አገልግሎት ስርዓት',
        'A robust, localized web-based registration system digitizing kebele resident IDs, vital records, and clearance certificates.' => 'የቀበሌ ነዋሪ መታወቂያዎችን፣ የወሳኝ ኩነቶች መዝገቦችን እና የማረጋገጫ ሰርተፍኬቶችን ዲጂታል የሚያደርግ በአካባቢው የተስማማ ጠንካራ የድረ ገጽ ምዝገባ ስርዓት።',
        'Hybrid Solar-Biomass Moringa Leaf Dryer for Women Cooperatives' => 'ለሴቶች ህብረት ስራ ማህበራት ድብልቅ የፀሐይ እና ባዮማስ የሞሪንጋ ቅጠል ማድረቂያ',
        'A controlled-temperature convective drying chamber designed for Konso organic moringa stenopetala leaves.' => 'ለኮንሶ ኦርጋኒክ የሞሪንጋ ስቴኖፔታላ ቅጠሎች የተነደፈ የሙቀት መጠኑ የሚቆጣጠር የአየር ማድረቂያ ክፍል።',
        'Senior ICT and Software Development Expert' => 'ከፍተኛ የአይሲቲ እና ሶፍትዌር ልማት ባለሙያ',
        'Senior Innovation and Appropriate Technology Specialist' => 'ከፍተኛ የፈጠራ እና ተስማሚ ቴክኖሎጂ ባለሙያ',
        'Electronics and Renewable Energy Expert' => 'የኤሌክትሮኒክስ እና ታዳሽ ኃይል ባለሙያ',
        'Senior Network Engineer and Systems Administrator' => 'ከፍተኛ የኔትወርክ መሐንዲስ እና የስርዓት አስተዳዳሪ',
        'Administrative Zone Compound, Karat Town, Konso Zone, South Ethiopia Regional State' => 'የአስተዳደር ዞን ግቢ፣ ካራት ከተማ፣ ኮንሶ ዞን፣ ኮንሶ ዞን፣ ደቡብ ኢትዮጵያ ክልላዊ መንግሥት',
        'Our Experts' => 'ባለሙያዎቻችን',
        'Latest News' => 'የቅርብ ጊዜ ዜናዎች',
        'Announcements' => 'ማስታወቂያዎች',
        'View All' => 'ሁሉንም ይመልከቱ',
        'View all news' => 'ሁሉንም ዜናዎች ይመልከቱ',
        'Our office' => 'ቢሮአችን',
        'Konso Zone, South Ethiopia Regional State' => 'ኮንሶ ዞን፣ ደቡብ ኢትዮጵያ ክልላዊ መንግሥት',
        'Konso Zone Innovation Technology Office' => 'ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት',
        'Focus Areas' => 'የትኩረት መስኮች',
        'Contact' => 'አድራሻ',
        'Connect to KZInT' => 'ከKZInT ጋር ይገናኙ',
        'Website:' => 'ድረ ገጽ፦',
        'Email:' => 'ኢሜይል፦',
        'Phone:' => 'ስልክ፦',
        'Tell:' => 'ስልክ፦',
        'Federal Ministry of Education' => 'የፌዴራል ትምህርት ሚኒስቴር',
        'South Ethiopia Regional State Alignment' => 'ከደቡብ ኢትዮጵያ ክልላዊ መንግሥት ጋር ያለ ትስስር',
        'Federal Ministry of Innovation and Technology Alignment' => 'ከፌዴራል ኢኖቬሽንና ቴክኖሎጂ ሚኒስቴር ጋር ያለ ትስስር',
        'Visit the South Ethiopia Innovation Bureau Website →' => 'የደቡብ ኢትዮጵያ ኢኖቬሽን ቢሮን ድረ ገጽ ይጎብኙ →',
        'Visit Ministry of Innovation and Technology Website' => 'የኢኖቬሽን እና ቴክኖሎጂ ሚኒስቴርን ድረ ገጽ ይጎብኙ',
        'Call the office' => 'ወደ ቢሮው ይደውሉ',
        'Facebook' => 'ፌስቡክ',
        'Telegram' => 'ቴሌግራም',
        'WhatsApp' => 'ዋትስአፕ',
        'Toggle navigation' => 'አሰሳን ይቀይሩ',
        'ICT and Digital Services' => 'የአይሲቲ እና ዲጂታል አገልግሎቶች',
        'Innovation and Technology Development' => 'ኢኖቬሽን እና የቴክኖሎጂ ልማት',
        'Emerging Technology Services' => 'አዳዲስ የቴክኖሎጂ አገልግሎቶች',
        'Capacity Building and Training' => 'አቅም ግንባታ እና ስልጠና',
        'Institutional and Community Support' => 'ተቋማዊ እና ማህበረሰብ ድጋፍ',
        'Latest - News' => 'የቅርብ ጊዜ - ዜና',
        'Latest - Gallery' => 'የቅርብ ጊዜ - ማዕከለ ስዕላት',
        'Latest - Announcement' => 'የቅርብ ጊዜ - ማስታወቂያ',
        'Connect on Facebook' => 'በፌስቡክ ይገናኙ',
        'Connect on Telegram' => 'በቴሌግራም ይገናኙ',
        'Connect on WhatsApp' => 'በዋትስአፕ ይገናኙ',
        'Specialized institutional divisions driving digital transformation, ICT connectivity, and innovation incubation across Konso Zone.' => 'በኮንሶ ዞን ዲጂታል ሽግግርን፣ የአይሲቲ ትስስርን እና የፈጠራ ስራዎችን የሚያስተባብሩ ልዩ የተቋም ክፍሎች።',
        'Bulletin and Opportunities' => 'ማስታወቂያዎች እና ዕድሎች',
        'Latest from Konso Zone' => 'ከኮንሶ ዞን የቅርብ ጊዜ ዜናዎች',
        'Read recent office news and official announcements. Visit Latest for vacancies, gallery posts, and more updates.' => 'የቅርብ ጊዜ የቢሮ ዜናዎችንና ይፋዊ ማስታወቂያዎችን ያንብቡ። ለሥራ ማስታወቂያዎች፣ ለፎቶ ማዕከለ-ስዕላት እና ለተጨማሪ ዝማኔዎች የቅርብ ጊዜ ገጹን ይጎብኙ።',
        'Message from the Office Head' => 'ከቢሮ ኃላፊው የተላለፈ መልዕክት',
        'Welcome to the official website of the Konso Zone Innovation Technology Office. We work with public institutions, innovators, researchers, educators, and communities across Konso Zone to address local needs through appropriate ICT, digital systems, training, applied research, and technology innovation.' => 'ወደ ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት ይፋዊ ድረ ገጽ እንኳን በደህና መጡ። የአካባቢ ፍላጎቶችን በተስማሚ አይሲቲ፣ ዲጂታል ስርዓቶች፣ ስልጠና፣ ተግባራዊ ምርምር እና የቴክኖሎጂ ፈጠራ ለመፍታት በኮንሶ ዞን ሙሉ ከመንግሥት ተቋማት፣ ከፈጣሪዎች፣ ከተመራማሪዎች፣ ከአስተማሪዎች እና ከማህበረሰቦች ጋር እንሰራለን።',
        'In alignment with:' => 'ከሚከተሉት ጋር በተጣጣመ መልኩ፦',
        'Federal MInT' => 'የፌዴራል MInT',
        'Our Institution' => 'ተቋማችን',
        'Innovation and Technology for Konso Zone' => 'ለኮንሶ ዞን ኢኖቬሽን እና ቴክኖሎጂ',
        'Vision' => 'ራዕይ',
        'Mission' => 'ተልዕኮ',
        'Institutional history' => 'የተቋሙ ታሪክ',
        'Mission and values' => 'ተልዕኮ እና እሴቶች',
        'Regional and federal alignment' => 'ክልላዊ እና ፌዴራላዊ ትስስር',
        'Services, Innovation and Support' => 'አገልግሎቶች፣ ፈጠራ እና ድጋፍ',
        'How the Office Can Help' => 'ቢሮው እንዴት ሊደግፍ ይችላል',
        'Explore available ICT, digital development, innovation, and capacity-building services. Scope and timing are confirmed after each request is reviewed.' => 'ያሉትን የአይሲቲ፣ የዲጂታል ልማት፣ የፈጠራ እና የአቅም ግንባታ አገልግሎቶች ይመልከቱ። የእያንዳንዱ ጥያቄ ወሰንና ጊዜ ከተገመገመ በኋላ ይረጋገጣል።',
        'Selected Services' => 'የተመረጡ አገልግሎቶች',
        'Browse Service Areas' => 'የአገልግሎት ዘርፎችን ይመልከቱ',
        'Request service' => 'አገልግሎት ይጠይቁ',
        'View All Technologies' => 'ሁሉንም ቴክኖሎጂዎች ይመልከቱ',
        'Technical details' => 'የቴክኒክ ዝርዝሮች',
        'Meet Our Expert Team' => 'የባለሙያ ቡድናችንን ያግኙ',
        'Meet the current experts supporting the Office’s technology, innovation, research, and capacity-building work.' => 'የቢሮውን የቴክኖሎጂ፣ የፈጠራ፣ የምርምር እና የአቅም ግንባታ ሥራዎች የሚደግፉትን የአሁኑን ባለሙያዎች ያግኙ።',
        'Professional Team' => 'የሙያ ቡድን',
        'Get in Touch' => 'ያግኙን',
        'Reach Our Karat Town Office' => 'የካራት ከተማ ቢሮአችንን ያግኙ',
        'Contact the Office' => 'ቢሮውን ያግኙ',
        'Track Service Request Status' => 'የአገልግሎት ጥያቄዎን ሁኔታ ይከታተሉ',
        'Enter your request tracking code to check its current status.' => 'የጥያቄዎን ወቅታዊ ሁኔታ ለማወቅ የመከታተያ ኮዱን ያስገቡ።',
        'Service request tracking code' => 'የአገልግሎት ጥያቄ መከታተያ ኮድ',
        'Track Request' => 'ጥያቄውን ይከታተሉ',
        'Institutional Services' => 'ተቋማዊ አገልግሎቶች',
        'Explore the office’s recorded initiatives, objectives, implementation progress, results, and project partners.' => 'የቢሮውን ተነሳሽነቶች፣ ዓላማዎች፣ የትግበራ እድገት፣ ውጤቶች እና የፕሮጀክት አጋሮች ይመልከቱ።',
        'Try another project type or view the full project list.' => 'ሌላ የፕሮጀክት ዓይነት ይምረጡ ወይም ሙሉውን ዝርዝር ይመልከቱ።',
        'Engineers, developers, network specialists, and technical trainers advancing innovation in Konso Zone.' => 'በኮንሶ ዞን ፈጠራን የሚያሳድጉ መሐንዲሶች፣ ገንቢዎች፣ የኔትወርክ ባለሙያዎች እና የቴክኒክ አሰልጣኞች።',
        'Profile image placeholder' => 'የመገለጫ ምስል ቦታ',
        'Try another discipline or browse the active expert list.' => 'ሌላ የሙያ ዘርፍ ይምረጡ ወይም የነቁ ባለሙያዎችን ዝርዝር ይመልከቱ።',
        'Get in touch with our leadership, technical desk, or kebele digital support team.' => 'ከአመራራችን፣ ከቴክኒክ ድጋፍ ክፍላችን ወይም ከቀበሌ ዲጂታል ድጋፍ ቡድናችን ጋር ይገናኙ።',
        'Office Information' => 'የቢሮ መረጃ',
        'Primary Telephone' => 'ዋና ስልክ ቁጥር',
        'Office Working Hours' => 'የቢሮ የስራ ሰዓት',
        'Geographic Location' => 'የጂኦግራፊያዊ አካባቢ',
        'Karat, Konso, South Ethiopia Regional State' => 'ካራት፣ ኮንሶ፣ ደቡብ ኢትዮጵያ ክልላዊ መንግሥት',
        'Send an Official Message' => 'ይፋዊ መልዕክት ይላኩ',
        'Message Sent Successfully!' => 'መልዕክቱ በተሳካ ሁኔታ ተልኳል!',
        'Your Name' => 'ስምዎ',
        'Phone Number' => 'ስልክ ቁጥር',
        'Employment and internship notices will be listed here when published by the office.' => 'በቢሮው ሲታተሙ የሥራ እና የልምምድ ማስታወቂያዎች እዚህ ይዘረዘራሉ።',
        'Core Mandates:' => 'ዋና ኃላፊነቶች፦',
        'Directorate Lead:' => 'የዳይሬክቶሬት ኃላፊ፦',
        'Key Projects' => 'ዋና ፕሮጀክቶች',
        'Grassroots and Modern Tech' => 'የህዝብ ደረጃ እና ዘመናዊ ቴክኖሎጂ',
        'Technologies and Innovations' => 'ቴክኖሎጂዎች እና ፈጠራዎች',
        'Showcasing grassroots inventions, engineering prototypes, and digital solutions developed in Konso Zone.' => 'በኮንሶ ዞን የተሰሩ የህዝብ ደረጃ ፈጠራዎችን፣ የምህንድስና ቅድመ ሞዴሎችን እና ዲጂታል መፍትሄዎችን ያሳያል።',
        'No technologies found' => 'ምንም ቴክኖሎጂ አልተገኘም',
        'Try resetting search keywords or category filters.' => 'የፍለጋ ቃላትን ወይም የምድብ ማጣሪያዎችን እንደገና ያስተካክሉ።',
        'Reset Filters' => 'ማጣሪያዎችን ዳግም ያስጀምሩ',
        'Filter' => 'አጣራ',
        'All' => 'ሁሉም',
        'Featured' => 'ተለይቶ የቀረበ',
        'Problem:' => 'ችግር፦',
        'Solution:' => 'መፍትሄ፦',
        'Public E-Services' => 'የህዝብ ኢ-አገልግሎቶች',
        'Office Service Requests' => 'የቢሮ አገልግሎት ጥያቄዎች',
        'Request Support and Track Progress' => 'ድጋፍ ይጠይቁ እና ሂደቱን ይከታተሉ',
        'Request ICT, digital systems, innovation, technology-transfer, or capacity-building support, then use your tracking code to follow progress.' => 'የአይሲቲ፣ የዲጂታል ስርዓቶች፣ የፈጠራ፣ የቴክኖሎጂ ሽግግር ወይም የአቅም ግንባታ ድጋፍ ይጠይቁ፤ ከዚያም የመከታተያ ኮድዎን በመጠቀም ሂደቱን ይከታተሉ።',
        'Track a Request' => 'ጥያቄን ይከታተሉ',
        'Enter the tracking code shown after your request was submitted.' => 'ጥያቄዎን ካስገቡ በኋላ የታየውን የመከታተያ ኮድ ያስገቡ።',
        'Request Status Guide' => 'የጥያቄ ሁኔታ መመሪያ',
        'Submitted:' => 'ቀርቧል፦',
        'Under Review:' => 'በግምገማ ላይ፦',
        'Accepted:' => 'ተቀባይነት አግኝቷል፦',
        'In Progress:' => 'በሂደት ላይ፦',
        'Rejected:' => 'ውድቅ ተደርጓል፦',
        'Request received and awaiting initial review.' => 'ጥያቄው ደርሶ የመጀመሪያ ግምገማን እየጠበቀ ነው።',
        'The request scope and available support are being assessed.' => 'የጥያቄው ወሰን እና የሚገኘው ድጋፍ እየተገመገሙ ነው።',
        'The request has been accepted for follow-up and coordination.' => 'ጥያቄው ለክትትልና ለማስተባበር ተቀባይነት አግኝቷል።',
        'Agreed technical support or coordination is underway.' => 'የተስማማው ቴክኒካዊ ድጋፍ ወይም ማስተባበር በሂደት ላይ ነው።',
        'Follow-up is complete and the outcome has been recorded.' => 'ክትትሉ ተጠናቋል፤ ውጤቱም ተመዝግቧል።',
        'The request was not accepted; check for any official feedback.' => 'ጥያቄው ተቀባይነት አላገኘም፤ ይፋዊ ምላሽ ካለ ይመልከቱ።',
        'Accepted / Assigned:' => 'ተቀባይነት አግኝቷል / ተመድቧል፦',
        'Completed:' => 'ተጠናቋል፦',
        'Please keep this tracking code to check status updates. Our officers will contact you via phone or email.' => 'የሁኔታ ዝማኔዎችን ለመከታተል ይህን ኮድ ይያዙ። የቢሮ ሰራተኞች በስልክ ወይም በኢሜይል ያገኙዎታል።',
        'Fill out the official request form below. We support sector bureaus, health posts, schools, and citizens.' => 'ከታች ያለውን ይፋዊ የጥያቄ ቅጽ ይሙሉ። የዘርፍ ቢሮዎችን፣ የጤና ጣቢያዎችን፣ ትምህርት ቤቶችን እና ዜጎችን እናገለግላለን።',
        'Woreda / Kebele Location' => 'የወረዳ / ቀበሌ አካባቢ',
        'Problem or Technical Requirement Description' => 'የችግሩ ወይም የቴክኒክ ፍላጎቱ መግለጫ',
        'Partnership and shared progress' => 'አጋርነት እና የጋራ እድገት',
        'Work With Us' => 'ከእኛ ጋር ይስሩ',
        'We work with public offices, schools, and innovation and technology institutions to support practical collaboration across Konso Zone.' => 'በኮንሶ ዞን ሙሉ ተግባራዊ ትብብርን ለማጠናከር ከመንግሥት ጽሕፈት ቤቶች፣ ከትምህርት ቤቶች እና ከኢኖቬሽን እና ቴክኖሎጂ ተቋማት ጋር እንሰራለን።',
        'Our collaboration network' => 'የትብብር አውታረ መረባችን',
        'Submit a Collaboration Requisition' => 'የትብብር ጥያቄ ያስገቡ',
        'Institutions We Work With' => 'አብረን የምንሰራቸው ተቋማት',
        'We coordinate with institutions at woreda, kebele, zonal, regional, and national levels to connect local needs with digital development and innovation.' => 'የአካባቢውን ፍላጎቶች ከዲጂታል ልማት እና ፈጠራ ጋር ለማገናኘት በወረዳ፣ በቀበሌ፣ በዞን፣ በክልል እና በብሔራዊ ደረጃ ካሉ ተቋማት ጋር እንቀናጃለን።',
        'Woreda Offices' => 'የወረዳ ጽሕፈት ቤቶች',
        'All sector offices across Konso Zone, working together on institutional needs and public-service solutions.' => 'በኮንሶ ዞን ያሉ ሁሉም የዘርፍ ጽሕፈት ቤቶች በተቋማዊ ፍላጎቶች እና በሕዝብ አገልግሎት መፍትሄዎች ላይ በጋራ ይሰራሉ።',
        'All Kebele' => 'ሁሉም ቀበሌዎች',
        'Every kebele in the woreda, supporting community-centered digital access and local technology initiatives.' => 'በወረዳው ያሉ ሁሉም ቀበሌዎች ማህበረሰብን ያማከለ ዲጂታል ተደራሽነትን እና የአካባቢ ቴክኖሎጂ ተነሳሽነቶችን ይደግፋሉ።',
        'Schools' => 'ትምህርት ቤቶች',
        'Primary, secondary, and preparatory schools, including education and TVET collaboration.' => 'የመጀመሪያ ደረጃ፣ የሁለተኛ ደረጃ እና መሰናዶ ትምህርት ቤቶች፣ የትምህርት እና የTVET ትብብርን ጨምሮ።',
        'Coordination with the zonal Innovation and Technology department on aligned programs and technical support.' => 'በተጣጣሙ ፕሮግራሞች እና ቴክኒካዊ ድጋፍ ላይ ከዞኑ ኢኖቬሽን እና ቴክኖሎጂ መምሪያ ጋር እንቀናጃለን።',
        'Working with the South Ethiopia Innovation and Technology Bureau on regional priorities and shared initiatives.' => 'በክልላዊ ቅድሚያዎች እና በጋራ ተነሳሽነቶች ላይ ከደቡብ ኢትዮጵያ ኢኖቬሽን እና ቴክኖሎጂ ቢሮ ጋር እንሰራለን።',
        'Connecting local work with the national direction and programs of the Ministry of Innovation and Technology (MInT).' => 'የአካባቢ ስራዎችን ከብሔራዊ አቅጣጫ እና ከኢኖቬሽን እና ቴክኖሎጂ ሚኒስቴር (MInT) ፕሮግራሞች ጋር እናገናኛለን።',
        'Official collaboration request' => 'ይፋዊ የትብብር ጥያቄ',
        'Submit Sector Collaboration Requisition' => 'የዘርፍ ትብብር ጥያቄ ያስገቡ',
        'Government entities, civic associations, and development partners can submit collaborative innovation projects for joint engineering and institutional support.' => 'የመንግሥት አካላት፣ የሲቪክ ማህበራት እና የልማት አጋሮች ለጋራ የምህንድስና እና ተቋማዊ ድጋፍ የትብብር ፈጠራ ፕሮጀክቶችን ማቅረብ ይችላሉ።',
        'Your official collaboration proposal was submitted successfully. The office will review it and contact your liaison officer.' => 'ይፋዊ የትብብር ሀሳብዎ በተሳካ ሁኔታ ቀርቧል። ጽሕፈት ቤቱ ጥያቄዎን ገምግሞ የግንኙነት ኃላፊዎን ያነጋግራል።',
        'Please complete every field with valid contact details and a listed sector focus area.' => 'እባክዎ ሁሉንም መስኮች በትክክለኛ የግንኙነት መረጃ እና ከተዘረዘሩት የዘርፍ ትኩረት መስኮች በአንዱ ይሙሉ።',
        'We could not save your proposal. Please try again or contact the office directly.' => 'ሀሳብዎን ማስቀመጥ አልተቻለም። እባክዎ እንደገና ይሞክሩ ወይም በቀጥታ ጽሕፈት ቤቱን ያነጋግሩ።',
        'Sector Focus Area' => 'የዘርፍ ትኩረት መስክ',
        'Agriculture and Irrigation' => 'ግብርና እና መስኖ',
        'Healthcare and Clinics' => 'ጤና እና ክሊኒኮች',
        'Education and TVET' => 'ትምህርት እና TVET',
        'Public Administration and Kebeles' => 'ህዝብ አስተዳደር እና ቀበሌዎች',
        'NGO and Development Partner' => 'መንግሥታዊ ያልሆኑ ድርጅቶች እና የልማት አጋሮች',
        'Private Enterprise and Artisan' => 'የግል ድርጅቶች እና የእጅ ሙያ ባለሙያዎች',
        'NGO' => 'መንግሥታዊ ያልሆነ ድርጅት',
        'NGOs and Development Partners' => 'መንግሥታዊ ያልሆኑ ድርጅቶች እና የልማት አጋሮች',
        'Working with non-governmental organizations on community development, technology access, and innovation projects.' => 'በማህበረሰብ ልማት፣ የቴክኖሎጂ ተደራሽነት እና የፈጠራ ፕሮጀክቶች ላይ ከመንግሥታዊ ያልሆኑ ድርጅቶች ጋር መስራት።',
        'Non-governmental organizations partnering with the office on community development, technology access, and innovation projects.' => 'ከጽ/ቤቱ ጋር በማህበረሰብ ልማት፣ የቴክኖሎጂ ተደራሽነት እና የፈጠራ ፕሮጀክቶች ላይ የሚተባበሩ መንግሥታዊ ያልሆኑ ድርጅቶች።',
        'Organization / Institution Name' => 'የድርጅት / ተቋም ስም',
        'Official Phone' => 'ይፋዊ ስልክ',
        'Official Email' => 'ይፋዊ ኢሜይል',
        'Submit Official Proposal' => 'ይፋዊ ሀሳብ ያስገቡ',
        'Select a sector focus area' => 'የዘርፍ ትኩረት መስክ ይምረጡ',
        'Liaison Officer / Contact' => 'የግንኙነት ኃላፊ / አድራሻ',
        'Proposed Collaboration Scope and Objective' => 'የትብብር ወሰን እና ዓላማ',
        'Research and Development' => 'ምርምር እና ልማት',
        'Research' => 'ምርምር',
        'Innovation' => 'ፈጠራ',
        'Technology Transfer' => 'የቴክኖሎጂ ሽግግር',
        'Digitalization' => 'ዲጂታላይዜሽን',
        'The government changed the former Science and information Technology to the karat zurya Innovation and Technology office in 2019.' => 'በ2019 መንግሥት የቀድሞውን የሳይንስ እና ኢንፎርሜሽን ቴክኖሎጂ ቢሮ ወደ ኮንሶ ዞን ኢኖቬሽን እና ቴክኖሎጂ ቢሮ ቀይሯል።',
        'ICT Infrastructure and E-Government Directorate' => 'የአይሲቲ መሠረተ ልማት እና ኢ-መንግሥት ዳይሬክቶሬት',
        'Technology Transfer and Innovation Development Directorate' => 'የቴክኖሎጂ ሽግግር እና የፈጠራ ልማት ዳይሬክቶሬት',
        'Research, Development and Indigenous Knowledge Directorate' => 'የምርምር፣ ልማት እና ባህላዊ እውቀት ዳይሬክቶሬት',
        'Science, Technology and STEM Capacity Building Directorate' => 'የሳይንስ፣ ቴክኖሎጂ እና STEM አቅም ግንባታ ዳይሬክቶሬት',
        'Emerging Technologies and Automation Directorate' => 'የአዳዲስ ቴክኖሎጂዎች እና አውቶሜሽን ዳይሬክቶሬት',
        'Responsible for planning, installing, securing, and maintaining all woreda-level government enterprise LAN/WAN connections, server rooms, kebele point-to-point wireless links, data centers, and digital public portals.' => 'በወረዳ ደረጃ የመንግሥት LAN/WAN ግንኙነቶችን፣ የሰርቨር ክፍሎችን፣ የቀበሌ ገመድ አልባ አገናኞችን፣ የዳታ ማዕከላትን እና የዲጂታል ህዝብ ፖርታሎችን ያቅዳል፣ ይገነባል፣ ይጠብቃል እና ያስተዳድራል።',
        'Identifies community technological bottlenecks, screens grassroots inventive concepts, adapts proven agricultural and post-harvest tools, and prototypes customized machinery for Konso Zone farmers.' => 'የማህበረሰቡን የቴክኖሎጂ ችግሮች ይለያል፣ የአካባቢ ፈጠራ ሀሳቦችን ይገመግማል፣ የተረጋገጡ የግብርና መሳሪያዎችን ያስማማል እና ለኮንሶ ዞን ገበሬዎች ተስማሚ ማሽኖችን ያዘጋጃል።',
        'Carries out feasibility and impact studies, integrates scientific methodology with UNESCO-recognized Konso indigenous terracing and agro-forestry traditions, and publishes local technology working papers.' => 'የአዋጭነት እና የተፅዕኖ ጥናቶችን ያካሂዳል፣ ሳይንሳዊ ዘዴን ከበUNESCO እውቅና ካገኙ የኮንሶ ባህላዊ እርከን እርሻ እና የአግሮ-ፎሬስትሪ ልምዶች ጋር ያዋህዳል፣ የአካባቢ ቴክኖሎጂ ጥናታዊ ጽሑፎችንም ያትማል።',
        'Spearheads digital literacy curricula, secondary school robotics clubs, civil servant upskilling programs, coding bootcamps, and women-in-tech empowerment initiatives.' => 'የዲጂታል ንባብ እና ጽሕፈት ሥርዓተ ትምህርትን፣ የሮቦቲክስ ክለቦችን፣ የሰራተኞች ክህሎት ማሳደጊያ ፕሮግራሞችን፣ የኮዲንግ ስልጠናዎችን እና የሴቶችን ተሳትፎ የሚያበረታቱ ውጥኖችን ይመራል።',
        'Explores Internet of Things (IoT) sensors, mini solar micro-grids, smart irrigation valves, automated greenhouse controls, and applied artificial intelligence for crop health inspection.' => 'የኢንተርኔት ኦፍ ቲንግስ (IoT) ዳሳሾችን፣ አነስተኛ የፀሐይ ኃይል ማይክሮ ግሪዶችን፣ ብልህ የመስኖ ቫልቮችን፣ አውቶማቲክ የግሪንሀውስ ቁጥጥርን እና የሰብል ጤና ምርመራ ሰው ሰራሽ አስተውሎትን ያጠናል።',
        'Published' => 'ታትሟል',
        'Draft' => 'ረቂቅ',
        'Read More' => 'ተጨማሪ ያንብቡ',
        'Learn More' => 'ተጨማሪ ይወቁ',
        'Search' => 'ፈልግ',
        'Submit' => 'አስገባ',
        'Cancel' => 'ይቅር',
        'Name' => 'ስም',
        'Full Name' => 'ሙሉ ስም',
        'Phone' => 'ስልክ',
        'Email' => 'ኢሜይል',
        'Subject' => 'ርዕስ',
        'Message' => 'መልዕክት',
        'Category' => 'ምድብ',
        'Date' => 'ቀን',
        'Status' => 'ሁኔታ',
        'Title' => 'ርዕስ',
        'Description' => 'መግለጫ',
        'Objectives' => 'ዓላማዎች',
        'Partners' => 'አጋሮች',
        'Education' => 'ትምህርት',
        'Close' => 'ዝጋ',
        'Next' => 'ቀጣይ',
        'Previous' => 'ቀዳሚ',
    ];

    return $translations;
}

function siteTranslatePlain(string $text): string
{
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace('&', ' and ', $text);
    if (trim($text) === '') {
        return $text;
    }

    preg_match('/^\s*/u', $text, $leadingWhitespace);
    preg_match('/\s*$/u', $text, $trailingWhitespace);
    $normalizedText = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);

    if (siteLanguage() === 'am') {
        $translations = siteAmharicCopy();
        $text = $translations[$normalizedText] ?? $normalizedText;
        if ($text === $normalizedText && preg_match('/^([^:]+:)(.*)$/u', $normalizedText, $labelMatch)) {
            $translatedLabel = $translations[$labelMatch[1]] ?? null;
            if ($translatedLabel !== null) {
                $text = $translatedLabel . $labelMatch[2];
            }
        }
    } else {
        $text = $normalizedText;
    }

    return ($leadingWhitespace[0] ?? '') . $text . ($trailingWhitespace[0] ?? '');
}

function translateSiteText(string $text): string
{
    return htmlspecialchars(siteTranslatePlain($text), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function translateSiteOutput(string $html): string
{
    if (PHP_SAPI === 'cli') {
        return $html;
    }

    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type:') === 0 && stripos($header, 'text/html') === false) {
            return $html;
        }
    }

    $translationExemptions = [];
    $html = preg_replace_callback(
        '/<([a-z][\w:-]*)\b(?=[^>]*\btranslate\s*=\s*(["\'])no\2)[^>]*>[\s\S]*?<\/\1\s*>/i',
        static function (array $match) use (&$translationExemptions): string {
            $placeholder = 'KZIT_TRANSLATION_EXEMPT_' . count($translationExemptions) . '_END';
            $translationExemptions[$placeholder] = $match[0];
            return $placeholder;
        },
        $html
    ) ?? $html;

    $translatedHtml = preg_replace_callback(
        '/<!--[\s\S]*?-->|<(script|style|pre|code)\b[^>]*>[\s\S]*?<\/\1\s*>|>([^<]+)</i',
        static function (array $match): string {
            if (!array_key_exists(2, $match) || $match[2] === '') {
                return $match[0];
            }

            return '>' . translateSiteText($match[2]) . '<';
        },
        $html
    );

    if ($translatedHtml === null) {
        error_log('Local language rendering failed: ' . preg_last_error_msg());
        return $html;
    }

    $translatedHtml = preg_replace_callback(
        '/\b(alt|title|placeholder|aria-label)\s*=\s*(["\'])(.*?)\2/is',
        static function (array $match): string {
            $attributeText = siteTranslatePlain($match[3]);
            return $match[1] . '=' . $match[2] . htmlspecialchars($attributeText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $match[2];
        },
        $translatedHtml
    ) ?? $translatedHtml;

    return strtr($translatedHtml, $translationExemptions);
}

ob_start('translateSiteOutput');
