"""Build static English, Malay and Simplified Chinese editions from the public pages.

Translations are committed as data. The published website never calls a translation
service, and its language links work without JavaScript.
"""

from collections import defaultdict
from html import escape, unescape
from html.parser import HTMLParser
import json
from pathlib import Path
import re
import sys
from urllib.parse import urlsplit
from xml.etree import ElementTree as ET

from seo_site import BASE

ROOT = Path(__file__).parent
DIST = ROOT / "dist"
CATALOG = ROOT / "translations.json"
LANGUAGES = ("en", "ms", "zh-Hans")
PREFIX = {"en": "", "ms": "ms/", "zh-Hans": "zh/"}
LABEL = {"en": "English", "ms": "Bahasa Malaysia", "zh-Hans": "简体中文"}
SHORT = {"en": "EN", "ms": "BM", "zh-Hans": "中文"}
CURRENT = {"en": "Current", "ms": "Semasa", "zh-Hans": "当前"}
MANUAL = {
    "en": {},
    "ms": {"Home": "Laman Utama", "About Us": "Tentang Kami", "News & Events": "Berita & Acara",
           "Why Malaysia": "Mengapa Malaysia", "FAQs": "Soalan Lazim", "Contact Us": "Hubungi Kami",
           "Book a Consultation": "Tempah Konsultasi", "Book a consultation": "Tempah konsultasi",
           "Know what each cost covers": "Fahami fungsi setiap kos",
           "STF REVENUE · EXCHANGE 106, TRX": "STF REVENUE · EXCHANGE 106, TRX",
           "Support for what follows.": "Sokongan untuk langkah seterusnya.",
           "Malaysia My Second Home": "Malaysia My Second Home",
           "Understanding Malaysia My Second Home": "Memahami program Malaysia My Second Home",
           "Business setup & connections": "Penubuhan perniagaan & jaringan",
           "Business & connections": "Perniagaan & jaringan",
           "Coordinate application work and relevant specialists.": "Selaraskan proses permohonan dan pakar yang berkaitan.",
           "04 · SETTLE": "04 · MENETAP",
           "01 · LIVE": "01 · TINGGAL",
           "Dependants, renewals and permitted activities": "Tanggungan, pembaharuan dan aktiviti yang dibenarkan",
           "Licensing and regulatory guidance": "Panduan pelesenan dan peraturan",
           "Make Malaysia your": "Jadikan Malaysia", "second home.": "rumah kedua anda.",
           "Your Complete": "Perjalanan Lengkap Anda", "Malaysia Journey": "di Malaysia",
           "Choose a place to": "Cari tempat untuk", "belong.": "menetap.",
           "A local partner for your": "Rakan tempatan untuk", "Malaysia plan.": "rancangan anda di Malaysia.",
           "Start with your": "Mulakan dengan", "Clear answers for your": "Jawapan jelas untuk",
           "Start Your Malaysia Journey Today": "Mulakan Perjalanan Anda di Malaysia Hari Ini",
           "Malaysia plans.": "rancangan anda di Malaysia.",
           "What STF Revenue brings together": "Bagaimana STF Revenue menyatukan sokongan",
           "Business establishment": "Penubuhan perniagaan",
           "Company incorporation": "Penubuhan syarikat",
           "Transport": "Pengangkutan", "TRANSPORT": "PENGANGKUTAN",
           "Twenty years is not one passport sticker": "Tempoh 20 tahun memerlukan urusan pas yang berterusan",
           "Pre-screen": "Semakan awal", "Submit": "Hantar permohonan",
           "Complete conditions": "Lengkapkan syarat", "Family": "Keluarga",
           "What will you do?": "Apa yang ingin anda lakukan?",
           "What will you commit?": "Komitmen apa yang anda sedia buat?",
           "What an application involves": "Langkah permohonan MM2H",
           "Plan the steps beyond the letter": "Rancang langkah selepas kelulusan",
           "Submission": "Penghantaran permohonan", "Spouse and children": "Pasangan dan anak-anak",
           "During the pass": "Sepanjang tempoh pas", "Explore": "Terokai",
           "Home from": "Harga rumah bermula", "Pass term": "Tempoh pas",
           "COSTS TO PLAN": "KOS YANG PERLU DIRANCANG",
           "Indicative STF agency fees are RM40,000 for Silver and SEZ/SFZ, RM55,000 for Gold, and RM70,000 for Platinum. Request a current written quotation showing exactly which government or third-party charges are included.": "Anggaran yuran agensi STF ialah RM40,000 bagi Silver dan SEZ/SFZ, RM55,000 bagi Gold, serta RM70,000 bagi Platinum. Minta sebut harga bertulis terkini yang menyatakan dengan jelas caj kerajaan atau pihak ketiga yang termasuk.",
           "Residency": "Program", "Programmes": "Residensi",
           "Property &": "Hartanah &", "Investment": "Pelaburan",
           "Business &": "Perniagaan &", "Corporate": "Korporat",
           "Lifestyle &": "Gaya Hidup &", "Relocation": "Penempatan Semula",
           "Apply or establish": "Mohon atau tubuhkan syarikat",
           "Contact": "Hubungi Kami", "Our Services": "Perkhidmatan Kami",
           "STF Revenue": "STF Revenue", "STF REVENUE": "STF REVENUE",
           "STF Revenue (MM2H) Sdn Bhd": "STF Revenue (MM2H) Sdn Bhd",
           "MM2H": "MM2H", "PVIP": "PVIP", "TRX": "TRX",
           "Silver": "Silver", "Gold": "Gold", "Platinum": "Platinum"},
    "zh-Hans": {"Home": "首页", "About Us": "关于我们", "News & Events": "新闻与活动",
                "Why Malaysia": "为什么选择马来西亚", "FAQs": "常见问题", "Contact Us": "联系我们",
                "Book a Consultation": "预约咨询", "Book a consultation": "预约咨询",
                "STF Revenue": "STF Revenue", "STF REVENUE": "STF REVENUE",
                "STF Revenue (MM2H) Sdn Bhd": "STF Revenue (MM2H) Sdn Bhd",
                "MM2H": "MM2H", "PVIP": "PVIP", "TRX": "TRX",
                "Silver": "Silver", "Gold": "Gold", "Platinum": "Platinum"},
}
MANUAL["en"].update({
    "STF REVENUE在 TRX 开设新的零售办事处作为一站式MM2H中心": "STF Revenue Opens One-Stop MM2H Centre at TRX",
    "在马来西亚开展业务- 海外人士完整指南": "Doing Business in Malaysia: A Guide for Foreign Entrepreneurs",
    "在马来西亚开展事业-海外人士完整指南": "Doing Business in Malaysia: A Guide for Foreign Entrepreneurs",
    "Pusat sehenti MM2H di TRX perkukuh daya tarikan Malaysia": "TRX One-Stop MM2H Centre Strengthens Malaysia’s Appeal",
    "Pusat sehenti MM2H di TRX perkukuh daya tarikan Malaysia kepada ekspatriat": "TRX One-Stop MM2H Centre Strengthens Malaysia’s Appeal to Expatriates",
    "PUSAT SEHENTI MM2H DI TRX PERKUKUH DAYA TARIKAN MALAYSIA KEPADA EKSPATRIAT, DITERAJUI STF REVENUE": "STF Revenue’s TRX One-Stop MM2H Centre Strengthens Malaysia’s Appeal to Expatriates",
})
MANUAL["zh-Hans"].update({
    "Your gateway to": "开启您的", "Malaysia.": "马来西亚之旅。",
    "Business setup & connections": "企业设立与商务联系",
    "Coordinate application work and relevant specialists.": "协调申请流程及相关专业人士。",
    "01 · LIVE": "01 · 居留",
    "Support for what follows.": "从申请到落地，持续为您提供支持。",
    "Choose a place to": "找到属于您的", "belong.": "理想家园。",
    "Make a move with": "每一步投资", "clarity.": "都更清晰。",
    "Your Complete": "您的马来西亚之旅", "Malaysia Journey": "从规划到落地",
    "Residency": "居留", "Programmes": "计划", "Property &": "房产与",
    "Business &": "商业与", "Corporate": "企业服务",
    "Lifestyle &": "生活与", "Relocation": "安居服务",
    "A local partner for your Malaysia plan.": "您在马来西亚值得信赖的本地伙伴。",
    "More than an application or a purchase.": "不止于申请或购置。",
    "A local partner for your": "您的本地伙伴，助力", "Malaysia plan.": "马来西亚计划。",
    "Start with your": "开启您的", "Clear answers for your": "关于您",
    "Malaysia plans.": "马来西亚计划的解答。",
    "What STF Revenue brings together": "STF Revenue 如何整合专业支持",
    "Personal guidance, from first question to arrival": "从初次咨询到抵达马来西亚，全程为您提供指引",
    "Stay alongside you": "全程相伴",
    "Business establishment": "企业设立", "Meet the people behind your plan.": "认识为您规划马来西亚未来的团队。",
    "Visit & contact": "联系我们", "A conversation is a good place to start": "从一次交流开始",
    "Visit or call our team": "到访或联系团队", "Choose the conversation that fits": "选择适合您的咨询方式",
    "A long-term route for": "兼顾生活与事业的", "life and business.": "长期签证路径。",
    "Twenty years is not one passport sticker": "20 年签证期需要持续办理相关手续",
    "Keep four dates in view": "记住四个重要日期", "Build the file before payment": "付款前备齐申请文件",
    "From first meeting to endorsement": "从初次咨询到签证签注",
    "Appoint an agent": "委托代理", "Pre-screen": "初步评估", "Submit": "提交申请",
    "Complete conditions": "满足签证条件", "See the financial picture clearly": "清楚了解财务要求",
    "Government participation fees": "政府参与费用", "Start with a complete file": "从完整的申请材料开始",
    "Dependant duration": "家属签证期限",
    "Make Malaysia your": "在马来西亚", "second home.": "安享第二家园。",
    "What Malaysia My Second Home offers": "马来西亚第二家园计划提供什么？",
    "For a longer-term plan.": "适合规划较长期的居留。",
    "Higher threshold with permitted activities.": "较高的申请门槛，符合条件者可从事获准活动。",
    "Annual stay below age 50": "50 岁以下参与者的年度居留要求",
    "MOTAC lists minimum one-off participating fees of RM1,000 for Silver, RM3,000 for Gold, RM200,000 for Platinum and RM1,000 for SEZ/SFZ. Processing, pass, visa and renewal charges are separate.": "根据 MOTAC 公布的资料，Silver、Gold、Platinum 和 SEZ/SFZ 的一次性最低参与费分别为 RM1,000、RM3,000、RM200,000 和 RM1,000。申请处理、准证、签证及续期费用另计。",
    "The category fixed deposit is held at a licensed Malaysian financial institution. The qualifying home purchase is a separate commitment, subject to the category and state rules.": "所需定存须存入马来西亚持牌金融机构。购买符合条件的房产属于另一项财务安排，并须遵守类别及各州的规定。",
    "STF Revenue checks and submits the application through the authorised process.": "STF Revenue 按授权流程检查并提交申请。",
    "Home after approval": "获批后的安居安排",
    "Match the property to your category": "选择符合类别要求的房产",
    "Life around the pass": "规划准证期间的生活",
    "The category term and the endorsement in a particular passport are different planning dates. Keep passport validity, annual-stay records, qualifying property and renewal timing under review.": "计划类别的有效期与护照上的准证签注日期可能不同。请留意护照有效期、年度居留记录、符合条件的房产及续期时间。",
    "During the pass": "准证有效期间",
    "Malaysia My Second Home (MM2H) is a renewable long-term social visit pass for eligible foreign nationals. It can support retirement, family life and a longer stay in Malaysia; it is not permanent residency or citizenship.": "马来西亚第二家园计划（MM2H）为符合条件的外国人士提供可续期的长期社交访问准证，适合规划退休、家庭生活或长期在马来西亚居住。它并不等同永久居留权或国籍。",
    "Compare the four current routes": "比较四种现行类别",
    "See the four routes side by side": "四种类别一览",
    "Know what each cost covers": "了解每项费用的用途",
    "Home from": "房产价格起", "Pass term": "准证期限",
    "For a shorter renewable term.": "适合规划较短期的可续期居留。",
    "Indicative STF agency fees are RM40,000 for Silver and SEZ/SFZ, RM55,000 for Gold, and RM70,000 for Platinum. Request a current written quotation showing exactly which government or third-party charges are included.": "STF 参考代理服务费：Silver 和 SEZ/SFZ 为 RM40,000，Gold 为 RM55,000，Platinum 为 RM70,000。申请前请索取最新书面报价，确认其中是否包含政府或第三方费用。",
    "Official programme charges": "官方计划费用", "STF agency fees": "STF 代理服务费",
    "What an application involves": "申请流程包括哪些步骤？",
    "Plan the steps beyond the letter": "获批后还需要规划什么？",
    "Property purchase": "购买房产", "A place to": "宜居的", "live well.": "马来西亚。",
    "Connected cities": "便利互联的城市", "From city energy to island calm": "从城市活力到海岛宁静",
    "Turn inspiration into a practical plan": "将向往变成可执行的计划",
    "For a family": "家庭生活", "For an investor": "投资规划", "For a founder": "创业发展",
    "Make the move feel manageable.": "让迁居马来西亚更从容。",
    "A practical plan for people, home and timing": "兼顾家人、住所与时间的迁居计划",
    "A simple arrival sequence": "清晰的抵达步骤",
    "Plan your arrival around real life.": "按实际生活需求规划抵达事宜。",
    "Property for the life or business you plan": "匹配生活与事业规划的房产",
    "From shortlist to handover": "从筛选房源到交接",
    "Make the next decision with context.": "充分了解情况，再做下一步决定。",
    "New, used or imported?": "新车、二手车还是进口车？",
    "Explore full programme details": "了解计划详情",
    "Find the full answer on the right page": "前往相关页面了解完整解答",
    "Tell us your goal": "告诉我们您的目标", "Find the right path": "找到合适的路径",
    "Apply or establish": "办理申请或设立企业", "Keep moving": "安心推进下一步",
    "Two ways to plan a longer stay.": "两种长期居留路径",
    "Malaysia My Second Home": "马来西亚第二家园计划",
    "Your business needs more than a company number.": "在马来西亚开展业务，不止于注册公司。",
    "What happens after you buy or arrive?": "购置房产或抵达后，还需要做什么？",
    "After moving with family": "携家人迁居后",
    "Plan a longer stay with confidence.": "安心规划在马来西亚的长期居留。",
    "Real answers for your next step.": "解答您下一步的实际问题。",
    "Questions to ask before moving.": "迁居前值得了解的问题。",
    "Start Your Malaysia Journey Today": "开启您的马来西亚之旅",
    "Contact": "联系我们", "Our Services": "我们的服务",
})
MANUAL["ms"].update({
    "ABOUT STF REVENUE": "TENTANG STF REVENUE",
    "01 · LONG-TERM RESIDENCY": "01 · KEDIAMAN JANGKA PANJANG",
    "BUILD & CONNECT": "BINA & JALIN HUBUNGAN",
    "MM2H, PVIP, dependants and renewals": "MM2H, PVIP, tanggungan dan pembaharuan",
    "Taxman Malaysia": "Taxman Malaysia", "MICA": "MICA",
    "Support shaped around your next decision": "Sokongan untuk keputusan anda yang seterusnya",
    "Build your Malaysia operation with a clear sequence.": "Bina perniagaan anda di Malaysia dengan langkah yang jelas.",
    "Move from idea to operation": "Daripada idea kepada operasi",
    "The right expertise for each step.": "Kepakaran yang sesuai untuk setiap langkah.",
    "One starting point. A relevant introduction.": "Satu titik permulaan, dengan hubungan yang relevan.",
    "Make the move feel manageable.": "Rancang perpindahan anda dengan lebih mudah.",
    "Support for the whole Malaysia plan.": "Sokongan untuk seluruh rancangan anda di Malaysia.",
    "Stay close to what’s happening.": "Ikuti perkembangan terkini.",
    "Meet us at the conversation": "Temui kami di acara akan datang",
    "Plan beyond the first approval": "Rancang langkah selepas kelulusan pertama",
    "PVIP may fit a different plan from MM2H": "PVIP mungkin lebih sesuai untuk rancangan yang berbeza daripada MM2H",
})
MANUAL["zh-Hans"].update({
    "ABOUT STF REVENUE": "关于 STF REVENUE",
    "BUILD & CONNECT": "建立事业 · 拓展联系",
    "MM2H, PVIP, dependants and renewals": "MM2H、PVIP、家属及续期安排",
    "Taxman Malaysia": "Taxman Malaysia", "MICA": "MICA", "NAPEI Malaysia": "NAPEI Malaysia",
    "Built on trust, care and commitment": "以信任、关怀与承诺为基础",
    "Support shaped around your next decision": "围绕您的下一步决定提供支持",
    "A clearer route through STF support": "STF 助您理清下一步",
    "Build your Malaysia operation with a clear sequence.": "按清晰的步骤，在马来西亚开展业务。",
    "The work behind establishment and growth": "从企业设立到持续发展",
    "Move from idea to operation": "从构想到正式运营",
    "The right expertise for each step.": "每一步，都有合适的专业支持。",
    "One starting point. A relevant introduction.": "从一个起点，连接相关专业人士。",
    "Support around the wider plan": "兼顾整体规划的支持",
    "Organisations connected through STF activities": "通过 STF 活动建立联系的机构",
    "Budget beyond the purchase price": "购车价以外，还需预算什么？",
    "Stay close to what’s happening.": "关注 STF 最新动态。",
    "Meet us at the conversation": "在活动中与我们交流",
    "Plan beyond the first approval": "首次获批后，还需要如何规划？",
    "PVIP may fit a different plan from MM2H": "PVIP 或许更适合与 MM2H 不同的长期规划",
})
TRANSLATABLE_ATTRS = {"alt", "aria-label", "placeholder", "title", "data-lightbox-alt"}
META_TEXT = {"description", "og:title", "og:description", "og:image:alt",
             "twitter:title", "twitter:description", "twitter:image:alt"}
SKIP_TAGS = {"style", "script", "svg", "noscript", "code", "pre"}
VOID_TAGS = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta",
             "param", "source", "track", "wbr"}
NATIVE = {}
SUMMARIES = set()
TITLES = {}
for kind in ("news", "events"):
    for path in (ROOT / "content" / kind).glob("*.json"):
        item = json.loads(path.read_text())
        NATIVE[f"{kind}/{path.stem}.html"] = item.get("language", "en")
        SUMMARIES.add(item.get("summary", ""))
        TITLES[item.get("title", "")] = item.get("language", "en")


def language_for(path, text, explicit):
    if re.search(r"[\u3400-\u9fff]", text):
        return "zh-Hans"
    if text in SUMMARIES:
        return "en"
    if text in TITLES:
        return TITLES[text]
    native = NATIVE.get(path, "en")
    if native != "en":
        item = json.loads((ROOT / "content" / path.replace(".html", ".json")).read_text())
        if text == item.get("summary"):
            return "en"
        if text in {item.get("title"), item.get("title", "") + " | STF Revenue"}:
            return native
    if explicit:
        return "en" if explicit == "zh-Hans" else explicit
    return "en"


def translate(catalog, source, target, text, missing=None):
    text = unescape(text)
    if re.fullmatch(r"(?:RM|USD)[\d,.]+", text):
        return text
    if source == target or not any(c.isalpha() for c in text):
        return text
    if text in MANUAL[target]:
        return MANUAL[target][text]
    if text.endswith(" | STF Revenue") and text[:-14] in MANUAL[target]:
        return MANUAL[target][text[:-14]] + " | STF Revenue"
    key = f"{source}>{target}"
    result = catalog.get(key, {}).get(text)
    if result is None:
        if missing is not None:
            missing[key].add(text)
        return text
    if target == "ms":
        result = re.sub(r"\bPendapatan STF\b", "STF Revenue", result, flags=re.I)
        if re.search(r"Exchange 106", text, flags=re.I):
            result = re.sub(r"\bPertukaran 106\b", "Exchange 106", result, flags=re.I)
        if re.search(r"Malaysia My Second Home", text, flags=re.I):
            result = result.replace("Malaysia Rumah Kedua Saya", "Malaysia My Second Home")
        if "STF Group" in text:
            result = re.sub(r"\bKumpulan STF\b", "STF Group", result, flags=re.I)
        if re.search(r"one.stop", text, flags=re.I):
            result = re.sub(r"\bpusat satu tempat\b", "pusat sehenti", result, flags=re.I)
        if re.search(r"application", text, flags=re.I):
            result = re.sub(r"\b[Aa]plikasi\b", "permohonan", result)
        if re.search(r"\bprincipal\b", text, flags=re.I):
            result = re.sub(r"\b[Pp]emimpin\b", "pemohon utama", result)
        if re.search(r"dependant", text, flags=re.I):
            result = result.replace("caj pas anak", "caj pas tanggungan")
            result = result.replace("Penghidap", "Tanggungan").replace("penghidap", "tanggungan")
        if re.search(r"\bSilver\b", text):
            result = re.sub(r"\b[Pp]erak\b", "Silver", result)
        if re.search(r"\bGold\b", text):
            result = re.sub(r"\b[Ee]mas\b|\bmas\b", "Gold", result)
    elif target == "en":
        if "pusat sehenti" in text.lower():
            result = re.sub(r"(?:single[- ]stop|stop) cent(?:er|re)", "one-stop centre", result, flags=re.I)
            result = result.replace("attraction power", "appeal").replace("expatriats", "expatriates")
    elif target == "zh-Hans":
        if re.search(r"STF Revenue", text, flags=re.I):
            result = re.sub(r"STF\s*(?:收入|营收|收益)|(?:收入|营收|收益)\s*STF", "STF Revenue", result)
        if re.search(r"Exchange 106", text, flags=re.I):
            result = re.sub(r"交易所\s*106", "Exchange 106", result)
        if "Malaysia My Second Home" in text:
            result = result.replace("马来西亚我的第二家园", "马来西亚第二家园计划")
            result = result.replace("马来西亚我的第二家", "马来西亚第二家园计划")
        if re.search(r"programmes?", text, flags=re.I):
            result = result.replace("节目", "计划")
        if re.search(r"applications?", text, flags=re.I):
            result = result.replace("应用程序", "申请")
        if re.search(r"propert(?:y|ies)", text, flags=re.I):
            result = result.replace("财产", "房产")
        if all(re.search(rf"\b{tier}\b", text) for tier in ("Silver", "Gold", "Platinum")):
            result = result.replace("银、金、铂金", "Silver、Gold、Platinum")
            result = result.replace("银、金和铂金", "Silver、Gold 和 Platinum")
        if re.search(r"\bSilver\b", text):
            result = re.sub(r"银色|白银|银级", "Silver", result)
        if re.search(r"\bGold\b", text):
            result = re.sub(r"黄金|金级", "Gold", result)
        if re.search(r"\bPlatinum\b", text):
            result = re.sub(r"铂金|白金", "Platinum", result)
        if re.search(r"pass[- ]term", text, flags=re.I):
            result = result.replace("短期期限", "签证期限").replace("短期存款", "签证期限")
        for code, amount in re.findall(r"\b(RM|USD)([\d,]+)", text):
            unit = "令吉" if code == "RM" else "美元"
            result = result.replace(amount + unit, code + amount)
    return result


def translate_schema(value, path, target, catalog, missing):
    if isinstance(value, list):
        return [translate_schema(v, path, target, catalog, missing) for v in value]
    if isinstance(value, dict):
        out = {}
        for key, entry in value.items():
            if key in {"name", "headline", "description", "text", "alternateName", "articleBody"} and isinstance(entry, str):
                source = language_for(path, entry, None)
                out[key] = translate(catalog, source, target, entry, missing)
            elif key == "inLanguage":
                out[key] = {"en": "en-MY", "ms": "ms-MY", "zh-Hans": "zh-Hans"}[target]
            else:
                out[key] = translate_schema(entry, path, target, catalog, missing)
        return out
    if isinstance(value, str) and value.startswith(BASE) and not value.startswith(BASE + "assets/"):
        suffix = value[len(BASE):]
        if suffix and (suffix.startswith("#") or suffix.endswith("#organization") or suffix.endswith("#website")):
            return value
        return BASE + PREFIX[target] + suffix
    return value


def local_url(url, target, depth):
    if not url or url.startswith(("#", "mailto:", "tel:", "data:", "javascript:")):
        return url
    parts = urlsplit(url)
    if parts.scheme or parts.netloc or url.startswith("/"):
        return url
    if parts.path.startswith("assets/") or parts.path.startswith("../assets/"):
        return "../" + url
    if parts.path.endswith((".css", ".js", ".webp", ".jpg", ".jpeg", ".png", ".svg", ".pdf")):
        return "../" + url
    return url


class Localizer(HTMLParser):
    def __init__(self, path, target, catalog, missing):
        super().__init__(convert_charrefs=False)
        self.path, self.target, self.catalog, self.missing = path, target, catalog, missing
        self.depth = path.count("/")
        self.stack = []
        self.out = []
        self.schema = False
        self.pending = ""

    def flush(self):
        if self.pending:
            self.out.append(self.text(self.pending))
            self.pending = ""

    def source(self, text):
        explicit = next((lang for _, lang in reversed(self.stack) if lang), None)
        return language_for(self.path, text, explicit)

    def text(self, raw):
        decoded = unescape(raw)
        match = re.match(r"^(\s*)(.*?)(\s*)$", decoded, re.S)
        if not match or not match.group(2):
            return raw
        left, core, right = match.groups()
        result = translate(self.catalog, self.source(core), self.target, core, self.missing)
        return escape(left + result + right, quote=False)

    def handle_starttag(self, tag, attrs):
        self.flush()
        attrs = list(attrs)
        options = dict(attrs)
        if "lang" in options:
            attrs = [(k, self.target if k == "lang" else v) for k, v in attrs]
        if tag == "meta":
            key = options.get("name") or options.get("property")
            attrs = [(k, self.text(v) if k == "content" and key in META_TEXT else
                      {"en": "en_MY", "ms": "ms_MY", "zh-Hans": "zh_CN"}[self.target]
                      if k == "content" and key == "og:locale" else
                      BASE + PREFIX[self.target] + v[len(BASE):]
                      if k == "content" and key == "og:url" and v.startswith(BASE) else v)
                     for k, v in attrs]
        elif tag == "link" and options.get("rel") == "canonical":
            attrs = [(k, BASE + PREFIX[self.target] + v[len(BASE):] if k == "href" and v.startswith(BASE) else v)
                     for k, v in attrs]
        if tag == "script" and options.get("type") == "application/ld+json":
            self.schema = True
        modified = []
        for key, value in attrs:
            if value is None:
                modified.append(key)
                continue
            if key in TRANSLATABLE_ATTRS:
                value = self.text(value)
                value = unescape(value)
            elif key in {"href", "src", "poster", "data-lightbox-src"}:
                if tag == "link" and options.get("rel") == "canonical":
                    pass
                elif key == "href" and value.startswith(BASE) and value[len(BASE):].split("#", 1)[0].endswith(".html"):
                    value = BASE + PREFIX[self.target] + value[len(BASE):]
                elif self.target != "en":
                    value = local_url(value, self.target, self.depth)
            elif key == "srcset" and self.target != "en":
                value = re.sub(r"(?<![\w./])(?:\.\./)*assets/[^\s,]+", lambda m: "../" + m.group(), value)
            elif key == "style" and self.target != "en":
                value = re.sub(r"url\((['\"]?)(?:\.\./)*assets/", lambda m: "url(" + m.group(1) + "../" * (self.depth + 1) + "assets/", value)
            modified.append(f'{key}="{escape(value, quote=True)}"')
        self.out.append("<" + tag + (" " + " ".join(modified) if modified else "") + ">")
        if tag not in VOID_TAGS:
            self.stack.append((tag, options.get("lang") if tag != "html" else None))

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)
        if tag not in VOID_TAGS:
            self.stack.pop()
            self.out[-1] = self.out[-1][:-1] + "/>"

    def handle_endtag(self, tag):
        self.flush()
        if self.stack:
            self.stack.pop()
        if tag == "script":
            self.schema = False
        self.out.append(f"</{tag}>")

    def handle_data(self, data):
        if self.schema:
            try:
                value = json.loads(data)
                value = translate_schema(value, self.path, self.target, self.catalog, self.missing)
                self.out.append(json.dumps(value, ensure_ascii=False, separators=(",", ":")).replace("<", "\\u003c"))
            except json.JSONDecodeError:
                self.out.append(data)
        elif any(tag in SKIP_TAGS for tag, _ in self.stack):
            if self.target != "en" and any(tag == "style" for tag, _ in self.stack):
                data = re.sub(r"url\((['\"]?)(?:\.\./)*assets/", lambda m: "url(" + m.group(1) + "../" * (self.depth + 1) + "assets/", data)
            self.out.append(data)
        else:
            self.pending += data

    def handle_entityref(self, name):
        self.handle_data("&" + name + ";")

    def handle_charref(self, name):
        self.handle_data("&#" + name + ";")

    def handle_comment(self, data):
        self.out.append("<!--" + data + "-->")

    def handle_decl(self, decl):
        self.out.append("<!" + decl + ">")

    def render(self, html):
        self.feed(html)
        self.flush()
        return "".join(self.out)


def navigation(html, path, lang):
    location = path
    if path in NATIVE:
        item = json.loads((ROOT / "content" / path.replace(".html", ".json")).read_text())
        location = item.get("canonical_path") or path
    if lang == "en":
        up = "../" * path.count("/")
    else:
        up = "../" * (path.count("/") + 1)
    items = [(language, up + PREFIX[language] + location) for language in LANGUAGES]
    links = "".join(f'<a href="{escape(url)}" lang="{language}"' +
                    (' aria-current="page"' if language == lang else '') +
                    f'>{LABEL[language]}<small>{CURRENT[lang] if language == lang else ""}</small></a>'
                    for language, url in items)
    picker = ('<details class="language-picker"><summary aria-label="Select language">'
              '<svg class="icon language-globe" viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">'
              '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2c-6 5-6 15 0 20m0-20c6 5 6 15 0 20"/>'
              f'</svg><span>{SHORT[lang]}</span><svg class="icon nav-chevron" viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><path d="m6 9 6 6 6-6"/></svg>'
              f'</summary><div class="language-menu">{links}</div></details>')
    html, count = re.subn(r'<details class="language-picker">.*?</details>', lambda _: picker, html, count=1, flags=re.S)
    if count != 1:
        raise ValueError(f"Language picker missing on {path}")
    mobile = '<div class="mobile-language-links" aria-label="Languages">' + links + '</div>'
    nav_id = "nav" if path == "index.html" else "main-nav"
    html = re.sub(r'(<nav\b[^>]*\bid="' + nav_id + r'"[^>]*>.*?)(</nav>)',
                  lambda m: m.group(1) + mobile + m.group(2), html, count=1, flags=re.S)
    alternates = "".join(f'<link rel="alternate" hreflang="{language}" href="{BASE}{PREFIX[language]}{location if location != "index.html" else ""}">'
                         for language in LANGUAGES)
    alternates += f'<link rel="alternate" hreflang="x-default" href="{BASE}{location if location != "index.html" else ""}">'
    html = html.replace("</head>", f'<link rel="stylesheet" href="{up}language.css?v=lang-2">' + alternates + "</head>", 1)
    html = html.replace("site.js?v=nav-2", "site.js?v=lang-1")
    html = html.replace("subpages.js?v=nav-2", "subpages.js?v=lang-1")
    html = html.replace("faq-search.js?v=1", "faq-search.js?v=lang-1")
    return html


def homepage_script(html, lang, catalog, missing):
    """Translate copy that the homepage's interactive pathway inserts later."""
    def field(match):
        key, value = match.groups()
        if key == "src":
            result = ("../" if lang != "en" else "") + value
        else:
            result = translate(catalog, "en", lang, value, missing)
        return f"{key}: {json.dumps(result, ensure_ascii=False)}"
    html = re.sub(r"\b(src|alt|kicker|title|description|link): '([^']+)'", field, html)
    for phrase in ("Play slideshow", "Pause slideshow", "Play partner carousel", "Pause partner carousel",
                   "Play", "Pause", "Open menu", "Close menu", " of "):
        translated = translate(catalog, "en", lang, phrase, missing)
        if translated != phrase:
            html = html.replace("'" + phrase + "'", json.dumps(translated, ensure_ascii=False))
    return html


def build(collect=False):
    catalog = json.loads(CATALOG.read_text()) if CATALOG.exists() else {}
    missing = defaultdict(set)
    originals = sorted(path for path in DIST.rglob("*.html") if path.relative_to(DIST).parts[0] not in {"ms", "zh"})
    outputs = []
    for source in originals:
        path = source.relative_to(DIST).as_posix()
        html = (ROOT / path).read_text()
        for lang in LANGUAGES:
            localized = Localizer(path, lang, catalog, missing).render(html)
            localized = navigation(localized, path, lang)
            if path == "index.html":
                localized = homepage_script(localized, lang, catalog, missing)
            if not collect:
                output = DIST / PREFIX[lang] / path
                outputs.append((output, localized))
    if missing:
        data = {k: sorted(v) for k, v in missing.items()}
        (ROOT / "translation-missing.json").write_text(json.dumps(data, ensure_ascii=False, indent=2))
        print("Missing translations:", {k: len(v) for k, v in data.items()})
        if not collect:
            raise SystemExit("Complete translation-missing.json before building")
    elif (ROOT / "translation-missing.json").exists():
        (ROOT / "translation-missing.json").unlink()
    if collect:
        return
    for output, localized in outputs:
        output.parent.mkdir(parents=True, exist_ok=True)
        output.write_text(localized)
    tree = ET.parse(DIST / "sitemap.xml")
    ns = "http://www.sitemaps.org/schemas/sitemap/0.9"
    for source in originals:
        path = source.relative_to(DIST).as_posix()
        if path in NATIVE:
            item = json.loads((ROOT / "content" / path.replace(".html", ".json")).read_text())
            if item.get("canonical_path"):
                continue
        for lang in ("ms", "zh-Hans"):
            url = BASE + PREFIX[lang] + ("" if path == "index.html" else path)
            node = ET.SubElement(tree.getroot(), f"{{{ns}}}url")
            ET.SubElement(node, f"{{{ns}}}loc").text = url
    tree.write(DIST / "sitemap.xml", encoding="utf-8", xml_declaration=True)
    print(f"Localized {len(originals)} pages into English, Bahasa Malaysia and Simplified Chinese")


if __name__ == "__main__":
    build(collect="--collect" in sys.argv)
