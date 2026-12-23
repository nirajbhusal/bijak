"""Text of the tax guide page, in English and Nepali. Rendered by build.py."""
import html, pathlib, sys
REPO = 'https://github.com/nirajbhusal/bijak'
SITE = 'https://nirajbhusal.github.io/bijak/'


def ul(items, cls):
    return f'<ul class="checks {cls}">' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'


def page(L, root, home):
    e = html.escape
    secs = ''
    toc = ''
    for n, (sid, title, body) in enumerate(L['sections']):
        toc += f'<li><a href="#{sid}">{title}</a></li>'
        secs += f'''
  <section id="{sid}"{' class="alt"' if n % 2 else ''}>
    <div class="wrap prose">
      <h2>{title}</h2>
{body}
    </div>
  </section>'''
    return f'''<!DOCTYPE html>
<html lang="{L['lang']}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{L['title']}</title>
<meta name="description" content="{e(L['desc'])}">
<meta name="theme-color" content="#042f2e">
<link rel="icon" type="image/svg+xml" href="{root}logo.svg">
<link rel="stylesheet" href="{root}style.css">
<link rel="alternate" hreflang="ne" href="{SITE}ne/guide/">
<link rel="alternate" hreflang="en" href="{SITE}guide/">
</head>
<body>
<a class="skip" href="#main">{L['skip']}</a>
<header class="site">
  <div class="wrap">
    <a class="brand" href="{home}"><img src="{root}logo.svg" width="32" height="32" alt=""><b lang="ne">बीजक</b> <span>Bijak</span></a>
    <nav aria-label="{L['nav_label']}">
      <ul>
        <li><a href="{home}">{L['nav_home']}</a></li>
        <li><a class="lang" href="{L['other_href']}" lang="{L['other_lang']}" hreflang="{L['other_lang']}">{L['other_name']}</a></li>
        <li><a class="gh" href="{REPO}">GitHub</a></li>
      </ul>
    </nav>
  </div>
</header>
<main id="main">
  <div class="hero slim">
    <div class="wrap">
      <p class="eyebrow">{L['eyebrow']}</p>
      <h1>{L['h1']}</h1>
      <p class="lede">{L['lede']}</p>
    </div>
  </div>
  <div class="notice"><div class="wrap"><p><strong>{L['warn_b']}</strong> {L['warn']}</p></div></div>
  <div class="wrap"><nav class="toc" aria-label="{L['toc']}"><ol>{toc}</ol></nav></div>
{secs}
</main>
<footer>
  <div class="wrap">
    <span class="brand"><img src="{root}logo.svg" width="24" height="24" alt="">बीजक (Bijak)</span>
    <span>{L['disclaimer']}</span>
    <a href="{REPO}/issues">{L['fix']}</a>
  </div>
</footer>
</body>
</html>
'''


def en():
    S = []
    S.append(('basics', 'PAN and VAT: the basics', '''      <p><strong>PAN</strong> (Permanent Account Number) is the nine-digit number that identifies a taxpayer. Every business needs one. <strong>VAT registration</strong> is a separate step on top of PAN: a VAT-registered business charges 13% VAT on taxable sales and files VAT returns.</p>
      <div class="grid two">
        <div class="card"><h3>PAN only</h3><p>Issues plain invoices, does not charge VAT, and cannot claim back the VAT it pays on purchases.</p></div>
        <div class="card"><h3>PAN with VAT</h3><p>Issues tax invoices with 13% VAT shown separately, files VAT returns, and can offset VAT paid on purchases.</p></div>
      </div>
      <p class="note">In Bijak, the setup screen asks which of the two you are, and bills are laid out accordingly.</p>'''))
    S.append(('vat', 'VAT essentials', '''      <ul class="facts">
        <li><b>Rate.</b> The standard rate is 13%. Some goods and services are exempt and exports are zero-rated.</li>
        <li><b>Who must register.</b> Guides for fiscal year 2083/84 report a yearly turnover limit of Rs 50 lakh for goods and Rs 30 lakh for services or mixed businesses, with 30 days to register after crossing it. Below the limit, registration is voluntary.</li>
        <li><b>Returns.</b> Most guides say VAT returns are monthly, due within 25 days after the month ends. Some small taxpayers may file less often.</li>
        <li><b>Purchases.</b> Keep purchase bills that show the seller's PAN. Without one, an expense may not be accepted.</li>
      </ul>
      <p class="note">These limits come from published tax guides, not from the law itself. Confirm them with your tax office or accountant.</p>'''))
    S.append(('dos', "Do's and don'ts for shops", f'''      <div class="grid two">
        <div class="card"><h3>Do</h3>{ul(["Give a bill for every sale, whether or not the customer asks.", "Number bills in order, with no gaps, starting again each fiscal year (Shrawan 1).", "Show your name, address and PAN on every bill, and the VAT separately if you are VAT-registered.", "Write the buyer's name and PAN on larger bills and on any bill to a registered business.", "Correct a mistake with a credit note or debit note that points to the original bill.", "Mark every reprint as a copy.", "Keep your records and backups for the years the law requires.", "File returns on time, even for a month with no sales."], "done")}</div>
        <div class="card"><h3>Don't</h3>{ul(["Don't edit or delete a bill after it is issued.", "Don't charge VAT if you are not VAT-registered.", "Don't split one sale into several bills to stay under a limit.", "Don't use billing software for real bills unless it is listed with the IRD and your tax office has approved your use of it.", "Don't keep a second set of bills outside your billing system.", "Don't ignore a failed upload to the IRD's central system; fix it and resend."], "dont")}</div>
      </div>'''))
    S.append(('sample', 'A sample bill, piece by piece', '''      <p>This is a tax invoice from Bijak's demo cafe. The names and numbers are made up; the parts are what a proper bill carries.</p>
      <div class="feature-row sample">
        <div class="shot"><img loading="lazy" src="../img/bill.png" width="1650" height="1140" alt="Sample tax invoice from the demo cafe showing seller details, bill number, dates, items, discount, VAT and total."></div>
        <ol class="parts">
          <li><b>Seller.</b> Business name, address and PAN (the demo uses 999999999).</li>
          <li><b>Title.</b> "Tax Invoice" for a VAT-registered seller, "Invoice" for PAN only.</li>
          <li><b>Bill number and fiscal year.</b> For example bill 3 of 2083.084, with no gaps before it.</li>
          <li><b>Date.</b> In Bikram Sambat, with the AD date alongside.</li>
          <li><b>Buyer.</b> Name, and PAN when the buyer is a registered business.</li>
          <li><b>Items.</b> Description, quantity, rate and amount for each line.</li>
          <li><b>Totals.</b> Discount, taxable amount, 13% VAT and the grand total, each on its own line.</li>
          <li><b>Copy mark.</b> A reprint says "Copy of Original" with its count.</li>
        </ol>
      </div>
      <p class="note">Worked example: items worth Rs 5,760.00 less a Rs 400.00 discount give a taxable amount of Rs 5,360.00. VAT at 13% is Rs 696.80, so the customer pays Rs 6,056.80.</p>'''))
    S.append(('ebilling', 'Electronic billing and CBMS', '''      <ul class="facts">
        <li><b>Listed software.</b> Software used for electronic bills must be listed with the Inland Revenue Department under the e-billing procedure.</li>
        <li><b>Your own approval.</b> Using listed software is not enough. The business also needs permission from its own tax office to issue electronic bills.</li>
        <li><b>CBMS.</b> The Central Billing Monitoring System receives bill details from the software as they are issued. An IRD notice reportedly makes this compulsory above Rs 20 crore yearly turnover; other guides give different figures, so check the current notice.</li>
        <li><b>A revision is coming.</b> In December 2026 the IRD was reported to be revising the procedure: simpler online approval, rules for cloud (SaaS) software, a defined minimum feature list, and re-listing of existing software within six months.</li>
      </ul>
      <p class="note">Bijak is not yet listed. See <a href="''' + '{HOME}' + '''#compliance">where Bijak stands</a>.</p>'''))
    S.append(('prize', 'The bill prize scheme for customers', '''      <p>The IRD runs a lottery for shoppers who take bills, reported as the <span lang="ne">करदाता प्रोत्साहन उपहार कार्यक्रम, २०८३</span> (Taxpayer Incentive Prize Programme).</p>
      <ul class="facts">
        <li><b>Who can enter.</b> A customer who takes a bill for a purchase above Rs 100 from a PAN or VAT registered seller.</li>
        <li><b>How.</b> The customer enters the bill on the IRD's prize portal, <span lang="en">prize.ird.gov.np</span>, and gets a coupon for the draw.</li>
        <li><b>Prizes.</b> One winner a day receives Rs 1 lakh after tax, and one winner every 15 days receives a Rs 10 lakh bumper prize. A 25% windfall gains tax is deducted from prizes.</li>
        <li><b>Claiming.</b> A winner applies to the nearest tax office within 15 days with the original bill, identity document, bank details and PAN.</li>
      </ul>
      <div class="callout"><strong>What this means for your shop:</strong> more customers will ask for a proper bill, and they will type its details into an IRD system. The bill number, date, amount and your PAN must be correct and must match what you report.</div>
      <p class="note">Entry dates and deadlines change each round. Check the prize portal for the current ones.</p>'''))
    S.append(('updates', 'Recent changes (fiscal year 2083/84)', '''      <ul class="facts">
        <li><b>VAT rate unchanged</b> at 13%.</li>
        <li><b>New 5% VAT</b> reported on electricity use above 150 units per billing cycle and on ride-hailing services.</li>
        <li><b>Digital payments.</b> A 10% VAT incentive for customers who pay digitally was announced. Reports disagree on whether it is a discount, a rebate or cashback.</li>
        <li><b>Income tax.</b> The tax-free threshold for individuals was reported raised to Rs 10 lakh and the top rate lowered to 29%, from Shrawan 1, 2083.</li>
        <li><b>Billing law.</b> The Finance Act reportedly lets the IRD require taxpayers to connect to CBMS and to use a billing system the Department provides.</li>
        <li><b>Amnesty.</b> Schemes for people without PAN and for overdue returns, with fees and interest waived, were reported open until the end of Poush 2083 (mid-January 2027).</li>
      </ul>'''))
    S.append(('penalties', 'Penalties', '''      <p>The VAT Act sets fines for not registering when required, not issuing a bill, filing late and under-reporting tax, and interest is charged on unpaid tax. Published guides give different amounts for the same offences, so this page does not quote figures. Ask your tax office or accountant for the current ones.</p>'''))
    S.append(('verify', 'Where to confirm', '''      <ul class="facts">
        <li><b>Inland Revenue Department:</b> <span lang="en">ird.gov.np</span> for laws, procedures and notices.</li>
        <li><b>Prize portal:</b> <span lang="en">prize.ird.gov.np</span>.</li>
        <li><b>Your tax office</b> (Inland Revenue Office or Taxpayer Service Office).</li>
        <li><b>A registered accountant or auditor</b> for anything that affects what you pay.</li>
      </ul>
      <p class="note">Last reviewed: 23 December 2026 (8 Poush 2083). Spotted something wrong or out of date? <a href="''' + REPO + '''/issues">Tell us on GitHub</a>.</p>'''))
    return dict(lang='en', other_lang='ne', other_name='नेपाली', other_href='../ne/guide/',
                title='Tax guide for Nepali shops: PAN, VAT, bills and IRD rules — Bijak',
                desc="A plain-language guide for Nepali shop owners: PAN and VAT, do's and don'ts for bills, e-billing, the IRD bill prize scheme and recent changes.",
                skip='Skip to content', nav_label='Site', nav_home='Bijak home', toc='On this page',
                eyebrow='Tax guide · कर मार्गदर्शन', h1='PAN, VAT and bills: <em>what a shop needs to know</em>',
                lede="A plain-language summary of the Inland Revenue Department's rules that matter at the counter: what to do, what not to do, the bill prize scheme, and what changed recently.",
                warn_b='Not official, and not tax advice.', warn='This guide was put together from news reports and published tax guides, not from the IRD directly, and some of those sources disagree. Confirm anything important with the IRD or an accountant before acting on it.',
                disclaimer='Not affiliated with the Inland Revenue Department of Nepal.', fix='Report a correction', sections=S)


def ne():
    S = []
    S.append(('basics', 'PAN र भ्याट: आधारभूत कुरा', '''      <p><strong>PAN</strong> (स्थायी लेखा नम्बर) करदाता चिनाउने नौ अङ्कको नम्बर हो। हरेक व्यवसायलाई यो चाहिन्छ। <strong>भ्याट दर्ता</strong> PAN भन्दा माथिको छुट्टै चरण हो: भ्याटमा दर्ता भएको व्यवसायले कर लाग्ने बिक्रीमा १३% भ्याट लिन्छ र भ्याट विवरण बुझाउँछ।</p>
      <div class="grid two">
        <div class="card"><h3>PAN मात्र</h3><p>साधारण बीजक जारी गर्छ, भ्याट लिँदैन, र खरिदमा तिरेको भ्याट कट्टी गर्न पाउँदैन।</p></div>
        <div class="card"><h3>PAN र भ्याट</h3><p>१३% भ्याट छुट्टै देखाएर कर बीजक जारी गर्छ, भ्याट विवरण बुझाउँछ, र खरिदमा तिरेको भ्याट मिलान गर्न पाउँछ।</p></div>
      </div>
      <p class="note">बीजकको सेटअप स्क्रिनले तपाईं कुन हो भनेर सोध्छ, र बिल त्यसैअनुसार बन्छ।</p>'''))
    S.append(('vat', 'भ्याटका मुख्य कुरा', '''      <ul class="facts">
        <li><b>दर।</b> सामान्य दर १३% हो। केही वस्तु तथा सेवा कर छुट हुन्छन् र निर्यातमा शून्य दर लाग्छ।</li>
        <li><b>कसले दर्ता गर्नुपर्छ।</b> आर्थिक वर्ष २०८३/८४ का मार्गदर्शनअनुसार वार्षिक कारोबार वस्तुमा रु ५० लाख र सेवा वा मिश्रित व्यवसायमा रु ३० लाख नाघेपछि ३० दिनभित्र दर्ता गर्नुपर्छ। त्यसभन्दा कममा दर्ता स्वेच्छिक हो।</li>
        <li><b>विवरण।</b> अधिकांश मार्गदर्शनअनुसार भ्याट विवरण मासिक हो र महिना सकिएको २५ दिनभित्र बुझाउनुपर्छ। केही साना करदाताले कम पटक बुझाउन पाउन सक्छन्।</li>
        <li><b>खरिद।</b> बिक्रेताको PAN भएको खरिद बिल सुरक्षित राख्नुहोस्। नभए खर्च मान्य नहुन सक्छ।</li>
      </ul>
      <p class="note">यी सीमा प्रकाशित कर मार्गदर्शनबाट लिइएका हुन्, कानुनको पाठबाट होइन। आफ्नो कर कार्यालय वा लेखापालसँग पुष्टि गर्नुहोस्।</p>'''))
    S.append(('dos', 'पसलले गर्नुपर्ने र गर्न नहुने', f'''      <div class="grid two">
        <div class="card"><h3>गर्नुपर्ने</h3>{ul(["ग्राहकले मागे पनि नमागे पनि हरेक बिक्रीको बिल दिनुहोस्।", "बिल नम्बर क्रमैसँग, बीचमा नछुटाई राख्नुहोस्, र हरेक आर्थिक वर्ष (साउन १) मा नयाँ सुरु गर्नुहोस्।", "हरेक बिलमा आफ्नो नाम, ठेगाना र PAN राख्नुहोस्; भ्याटमा दर्ता भए भ्याट छुट्टै देखाउनुहोस्।", "ठूला बिलमा र दर्तावाल व्यवसायलाई दिने बिलमा खरिदकर्ताको नाम र PAN लेख्नुहोस्।", "गल्ती भए मूल बिल उल्लेख गरेर क्रेडिट नोट वा डेबिट नोटबाट सच्याउनुहोस्।", "हरेक पुनः प्रिन्टमा प्रतिलिपि भनी जनाउनुहोस्।", "कानुनले तोकेको अवधिसम्म रेकर्ड र ब्याकअप सुरक्षित राख्नुहोस्।", "बिक्री नभएको महिनामा पनि विवरण समयमै बुझाउनुहोस्।"], "done")}</div>
        <div class="card"><h3>गर्न नहुने</h3>{ul(["जारी भइसकेको बिल नसच्याउनुहोस्, नमेटाउनुहोस्।", "भ्याटमा दर्ता नभई भ्याट नलिनुहोस्।", "सीमाभन्दा तल पार्न एउटै बिक्रीलाई धेरै बिलमा नटुक्र्याउनुहोस्।", "विभागमा सूचीकृत नभएको र आफ्नो कर कार्यालयबाट स्वीकृति नलिएको सफ्टवेयरबाट वास्तविक बिल नकाट्नुहोस्।", "बिलिङ प्रणालीबाहिर छुट्टै बिल नराख्नुहोस्।", "विभागको केन्द्रीय प्रणालीमा विवरण नपुगेको बेवास्ता नगर्नुहोस्; सच्याएर फेरि पठाउनुहोस्।"], "dont")}</div>
      </div>'''))
    S.append(('sample', 'नमुना बिल, भाग-भाग गरेर', '''      <p>यो बीजकको डेमो क्याफेको कर बीजक हो। नाम र अङ्क बनावटी हुन्; भागहरू भने पक्का बिलमा हुनुपर्ने नै हुन्।</p>
      <div class="feature-row sample">
        <div class="shot"><img loading="lazy" src="../../img/bill.png" width="1650" height="1140" alt="डेमो क्याफेको नमुना कर बीजक: बिक्रेताको विवरण, बिल नम्बर, मिति, सामान, छुट, भ्याट र जम्मा।"></div>
        <ol class="parts">
          <li><b>बिक्रेता।</b> व्यवसायको नाम, ठेगाना र PAN (डेमोमा 999999999)।</li>
          <li><b>शीर्षक।</b> भ्याटमा दर्ता भए “Tax Invoice” (कर बीजक), PAN मात्र भए “Invoice” (बीजक)।</li>
          <li><b>बिल नम्बर र आर्थिक वर्ष।</b> जस्तै २०८३.०८४ को बिल नं. ३, अघिका नम्बर नछुटेको।</li>
          <li><b>मिति।</b> विक्रम संवत्‌मा, सँगै ई.सं. मिति।</li>
          <li><b>खरिदकर्ता।</b> नाम, र दर्तावाल व्यवसाय भए PAN।</li>
          <li><b>सामान।</b> हरेक लहरमा विवरण, परिमाण, दर र रकम।</li>
          <li><b>जम्मा।</b> छुट, कर लाग्ने रकम, १३% भ्याट र कुल जम्मा, प्रत्येक छुट्टै लहरमा।</li>
          <li><b>प्रतिलिपिको चिह्न।</b> पुनः प्रिन्टमा गन्तीसहित “Copy of Original” लेखिन्छ।</li>
        </ol>
      </div>
      <p class="note">उदाहरण: रु ५,७६०.०० को सामानमा रु ४००.०० छुट दिँदा कर लाग्ने रकम रु ५,३६०.०० हुन्छ। १३% भ्याट रु ६९६.८० हो, त्यसैले ग्राहकले रु ६,०५६.८० तिर्छन्।</p>'''))
    S.append(('ebilling', 'विद्युतीय बीजक र सीबीएमएस', '''      <ul class="facts">
        <li><b>सूचीकृत सफ्टवेयर।</b> विद्युतीय बीजक जारी गर्ने सफ्टवेयर कार्यविधिअनुसार आन्तरिक राजस्व विभागमा सूचीकृत हुनुपर्छ।</li>
        <li><b>आफ्नै स्वीकृति।</b> सूचीकृत सफ्टवेयर प्रयोग गरेर मात्र पुग्दैन। व्यवसायले आफ्नो कर कार्यालयबाट विद्युतीय बीजक जारी गर्ने अनुमति पनि लिनुपर्छ।</li>
        <li><b>सीबीएमएस।</b> केन्द्रीय बीजक अनुगमन प्रणाली (CBMS) मा बिल जारी हुनासाथ सफ्टवेयरबाटै विवरण पुग्छ। विभागको सूचनाअनुसार वार्षिक रु २० करोडभन्दा बढी कारोबारमा यो अनिवार्य भएको बताइएको छ; अन्य स्रोतले फरक अङ्क दिएकाले हालको सूचना हेर्नुहोस्।</li>
        <li><b>परिमार्जन हुँदै छ।</b> २०८३ पुसमा विभागले कार्यविधि परिमार्जन गर्दै गरेको समाचार आएको छ: अनलाइनबाट सहज स्वीकृति, क्लाउड (SaaS) सफ्टवेयरको व्यवस्था, न्यूनतम सुविधाको सूची, र सूचीकृत सफ्टवेयरले छ महिनाभित्र पुनः सूचीकरण गर्नुपर्ने।</li>
      </ul>
      <p class="note">बीजक अहिलेसम्म सूचीकृत छैन। <a href="''' + '{HOME}' + '''#compliance">बीजक कहाँ छ</a> हेर्नुहोस्।</p>'''))
    S.append(('prize', 'उपभोक्ताका लागि बिल पुरस्कार योजना', '''      <p>बिल लिने उपभोक्ताका लागि विभागले चिठ्ठा कार्यक्रम चलाएको छ, जसलाई <strong>करदाता प्रोत्साहन उपहार कार्यक्रम, २०८३</strong> भनिएको छ।</p>
      <ul class="facts">
        <li><b>कसले भाग लिन पाउँछ।</b> PAN वा भ्याटमा दर्ता भएको बिक्रेताबाट रु १०० भन्दा बढीको खरिदमा बिल लिने उपभोक्ता।</li>
        <li><b>कसरी।</b> उपभोक्ताले विभागको पुरस्कार पोर्टल <span lang="en">prize.ird.gov.np</span> मा बिल प्रविष्ट गरेर कुपन पाउँछन्।</li>
        <li><b>पुरस्कार।</b> दैनिक एक जनालाई करपछि रु १ लाख, र हरेक १५ दिनमा एक जनालाई रु १० लाखको बम्पर। पुरस्कारमा २५% आकस्मिक लाभ कर कट्टी हुन्छ।</li>
        <li><b>दाबी।</b> विजेताले १५ दिनभित्र सक्कल बिल, परिचयपत्र, बैंक खाताको विवरण र PAN सहित नजिकको कर कार्यालयमा निवेदन दिनुपर्छ।</li>
      </ul>
      <div class="callout"><strong>तपाईंको पसलका लागि यसको अर्थ:</strong> अब धेरै ग्राहकले पक्का बिल माग्नेछन्, र त्यसको विवरण विभागको प्रणालीमा भर्नेछन्। बिल नम्बर, मिति, रकम र तपाईंको PAN सही हुनुपर्छ र तपाईंले बुझाएको विवरणसँग मिल्नुपर्छ।</div>
      <p class="note">प्रविष्टिको मिति र म्याद हरेक चरणमा फेरिन्छ। हालको जानकारी पुरस्कार पोर्टलमा हेर्नुहोस्।</p>'''))
    S.append(('updates', 'हालैका परिवर्तन (आर्थिक वर्ष २०८३/८४)', '''      <ul class="facts">
        <li><b>भ्याट दर यथावत्</b> १३%।</li>
        <li><b>नयाँ ५% भ्याट।</b> प्रति बिलिङ अवधि १५० युनिटभन्दा बढी बिजुली खपत र राइड-हेलिङ सेवामा लाग्ने बताइएको छ।</li>
        <li><b>डिजिटल भुक्तानी।</b> विद्युतीय माध्यमबाट भुक्तानी गर्ने उपभोक्तालाई भ्याटको १०% प्रोत्साहन घोषणा भएको छ। यो छुट, फिर्ता वा क्यासब्याक कुन रूपमा हो भन्नेमा स्रोतहरू एकमत छैनन्।</li>
        <li><b>आयकर।</b> व्यक्तिको कर नलाग्ने सीमा रु १० लाख पुर्‍याइएको र माथिल्लो दर २९% मा झारिएको बताइएको छ, २०८३ साउन १ देखि लागू।</li>
        <li><b>बिलिङसम्बन्धी कानुन।</b> आर्थिक ऐनले विभागलाई करदातालाई सीबीएमएसमा आबद्ध हुन र विभागले उपलब्ध गराएको बिलिङ प्रणाली प्रयोग गर्न लगाउन सक्ने अधिकार दिएको बताइएको छ।</li>
        <li><b>छुट योजना।</b> PAN नलिएका र विवरण बुझाउन बाँकी रहेकाका लागि शुल्क र ब्याज मिनाहा हुने योजना २०८३ पुस मसान्तसम्म खुला रहेको बताइएको छ।</li>
      </ul>'''))
    S.append(('penalties', 'जरिवाना', '''      <p>भ्याट ऐनले दर्ता गर्नुपर्नेमा नगर्ने, बिल जारी नगर्ने, विवरण ढिलो बुझाउने र कर कम देखाउनेलाई जरिवानाको व्यवस्था गरेको छ, र तिर्न बाँकी करमा ब्याज लाग्छ। एउटै कसुरका लागि प्रकाशित मार्गदर्शनहरूले फरक-फरक रकम लेखेकाले यहाँ अङ्क राखिएको छैन। हालको रकम आफ्नो कर कार्यालय वा लेखापालसँग बुझ्नुहोस्।</p>'''))
    S.append(('verify', 'कहाँ पुष्टि गर्ने', '''      <ul class="facts">
        <li><b>आन्तरिक राजस्व विभाग:</b> कानुन, कार्यविधि र सूचनाका लागि <span lang="en">ird.gov.np</span>।</li>
        <li><b>पुरस्कार पोर्टल:</b> <span lang="en">prize.ird.gov.np</span>।</li>
        <li><b>आफ्नो कर कार्यालय</b> (आन्तरिक राजस्व कार्यालय वा करदाता सेवा कार्यालय)।</li>
        <li><b>दर्तावाल लेखापाल वा लेखापरीक्षक</b>, तपाईंले तिर्ने रकममा असर पर्ने जुनसुकै कुराका लागि।</li>
      </ul>
      <p class="note">पछिल्लो समीक्षा: २०८३ पुस ८ (२३ डिसेम्बर २०२६)। केही गलत वा पुरानो भेट्नुभयो? <a href="''' + REPO + '''/issues">GitHub मा भन्नुहोस्</a>।</p>'''))
    return dict(lang='ne', other_lang='en', other_name='English', other_href='../../guide/',
                title='नेपाली पसलका लागि कर मार्गदर्शन: PAN, भ्याट, बिल र विभागका नियम — बीजक',
                desc='नेपाली पसल सञ्चालकका लागि सरल भाषामा: PAN र भ्याट, बिलमा गर्नुपर्ने र गर्न नहुने, विद्युतीय बीजक, बिल पुरस्कार योजना र हालैका परिवर्तन।',
                skip='मुख्य सामग्रीमा जानुहोस्', nav_label='साइट', nav_home='बीजक गृहपृष्ठ', toc='यस पृष्ठमा',
                eyebrow='कर मार्गदर्शन · Tax guide', h1='PAN, भ्याट र बिल: <em>पसलले जान्नुपर्ने कुरा</em>',
                lede='काउन्टरमा काम लाग्ने आन्तरिक राजस्व विभागका नियमको सरल सार: के गर्ने, के नगर्ने, बिल पुरस्कार योजना, र हालै के फेरियो।',
                warn_b='यो आधिकारिक होइन, र कर परामर्श पनि होइन।', warn='यो मार्गदर्शन समाचार र प्रकाशित कर मार्गदर्शनका आधारमा तयार पारिएको हो, विभागबाट सिधै होइन, र केही स्रोत एकअर्कासँग मिल्दैनन्। महत्त्वपूर्ण कुरामा कदम चाल्नुअघि विभाग वा लेखापालसँग पुष्टि गर्नुहोस्।',
                disclaimer='यो आन्तरिक राजस्व विभागसँग आबद्ध छैन।', fix='सच्याउनुपर्ने कुरा पठाउनुहोस्', sections=S)


