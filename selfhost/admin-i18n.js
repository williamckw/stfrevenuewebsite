// Post Admin interface labels only. Article text, account names and entered values
// are never translated or changed by this file.
const adminTerms = [
  ['Dashboard', 'Papan pemuka', '控制台'],
  ['New post', 'Siaran baharu', '新建内容'],
  ['Website ↗', 'Laman web ↗', '网站 ↗'],
  ['Profile', 'Profil', '个人资料'],
  ['Log out', 'Log keluar', '退出登录'],
  ['Interface language', 'Bahasa antara muka', '界面语言'],
  ['Post Admin sign in', 'Log masuk Post Admin', 'Post Admin 登录'],
  ['Welcome back.', 'Selamat kembali。', '欢迎回来。'],
  ['Sign in to manage News & Events. Your drafts stay private until you publish them.', 'Log masuk untuk mengurus Berita & Acara. Draf hanya dapat dilihat oleh staf sehingga diterbitkan。', '登录后管理新闻与活动。草稿在发布前仅供内部人员查看。'],
  ['Username', 'Nama pengguna', '用户名'],
  ['Password', 'Kata laluan', '密码'],
  ['postadmin or staff username', 'postadmin atau nama pengguna staf', 'postadmin 或员工用户名'],
  ['Sign in →', 'Log masuk →', '登录 →'],
  ['Set password', 'Tetapkan kata laluan', '设置密码'],
  ['Account security', 'Keselamatan akaun', '账户安全'],
  ['Set your own password.', 'Tetapkan kata laluan anda sendiri。', '设置您自己的密码。'],
  ['Your temporary password must be changed before you can use Post Admin.', 'Tukar kata laluan sementara sebelum menggunakan Post Admin。', '使用 Post Admin 前，请先更换临时密码。'],
  ['Current password', 'Kata laluan semasa', '当前密码'],
  ['New password', 'Kata laluan baharu', '新密码'],
  ['Confirm new password', 'Sahkan kata laluan baharu', '确认新密码'],
  ['Update password →', 'Kemas kini kata laluan →', '更新密码 →'],
  ['My profile', 'Profil saya', '我的资料'],
  ['Post Admin account', 'Akaun Post Admin', 'Post Admin 账户'],
  ['Manage your account details and sign-in password.', 'Urus butiran akaun dan kata laluan anda。', '管理您的账户资料和登录密码。'],
  ['Staff access controls are below.', 'Kawalan akses staf tertera di bawah。', '下方可管理员工权限。'],
  ['My details', 'Butiran saya', '我的资料'],
  ['Password', 'Kata laluan', '密码'],
  ['Staff users', 'Pengguna staf', '员工账户'],
  ['Last sign-in', 'Log masuk terakhir', '上次登录'],
  ['Last sign-in:', 'Log masuk terakhir:', '上次登录：'],
  ['Not set', 'Belum ditetapkan', '未设置'],
  ['Not recorded', 'Tiada rekod', '无记录'],
  ['Admin account', 'Akaun pentadbir', '管理员账户'],
  ['Editor account', 'Akaun editor', '编辑账户'],
  ['Admin', 'Pentadbir', '管理员'],
  ['Editor', 'Editor', '编辑'],
  ['Notification email', 'E-mel pemberitahuan', '通知邮箱'],
  ['Update my email', 'Kemas kini e-mel saya', '更新我的邮箱'],
  ['Account notices go to this address. An administrator still controls access.', 'Notis akaun dihantar ke alamat ini. Pentadbir tetap mengawal akses。', '账户通知会发送到此邮箱。访问权限仍由管理员控制。'],
  ['Email address', 'Alamat e-mel', '邮箱地址'],
  ['Save email', 'Simpan e-mel', '保存邮箱'],
  ['Change password', 'Tukar kata laluan', '修改密码'],
  ['Use a unique password of at least 12 characters.', 'Gunakan kata laluan unik sekurang-kurangnya 12 aksara。', '请使用至少 12 个字符的独立密码。'],
  ['Administration', 'Pentadbiran', '管理设置'],
  ['Users & access', 'Pengguna & akses', '用户与权限'],
  ['Add staff accounts, approve access and manage roles. Editors can manage posts but cannot manage users.', 'Tambah akaun staf, luluskan akses dan urus peranan. Editor boleh mengurus siaran tetapi bukan pengguna。', '添加员工账户、批准访问并管理角色。编辑可管理内容，但不能管理用户。'],
  ['Add a staff user', 'Tambah pengguna staf', '添加员工账户'],
  ['Create a pending account with a notification email, then approve it. STF sends an access notice on approval. Share the temporary password privately; the user must replace it at first sign-in.', 'Cipta akaun menunggu kelulusan berserta e-mel, kemudian luluskan. Pemberitahuan dihantar selepas kelulusan. Kongsi kata laluan sementara secara peribadi; pengguna perlu menukarnya pada log masuk pertama。', '先创建待批准账户并填写通知邮箱，再批准访问。批准后会发送通知。请通过私下渠道提供临时密码，用户首次登录时必须更换。'],
  ['3–40 letters, numbers, dots, hyphens or underscores.', '3–40 huruf, nombor, titik, sengkang atau garis bawah。', '3–40 个字母、数字、句点、连字符或下划线。'],
  ['Staff email', 'E-mel staf', '员工邮箱'],
  ['Used only for account notifications. Approval, not email confirmation, controls access.', 'Hanya untuk pemberitahuan akaun. Akses bergantung pada kelulusan pentadbir, bukan pengesahan e-mel。', '仅用于账户通知。访问权限由管理员批准决定，无需邮箱验证。'],
  ['Temporary password', 'Kata laluan sementara', '临时密码'],
  ['Generate strong password', 'Jana kata laluan kukuh', '生成高强度密码'],
  ['Show password', 'Tunjukkan kata laluan', '显示密码'],
  ['Role', 'Peranan', '角色'],
  ['Editor · posts only', 'Editor · siaran sahaja', '编辑 · 仅管理内容'],
  ['Administrator · users and posts', 'Pentadbir · pengguna dan siaran', '管理员 · 管理用户及内容'],
  ['Create pending user →', 'Cipta pengguna menunggu kelulusan →', '创建待批准用户 →'],
  ['Staff accounts', 'Akaun staf', '员工账户'],
  ['Active', 'Aktif', '已启用'],
  ['Active · password change due', 'Aktif · perlu tukar kata laluan', '已启用 · 待修改密码'],
  ['Pending approval', 'Menunggu kelulusan', '待批准'],
  ['Suspended', 'Digantung', '已停用'],
  ['Approve access', 'Luluskan akses', '批准访问'],
  ['Suspend access', 'Gantung akses', '停用访问'],
  ['Send access email', 'Hantar e-mel akses', '发送访问通知'],
  ['Update role', 'Kemas kini peranan', '更新角色'],
  ['New temporary password', 'Kata laluan sementara baharu', '新临时密码'],
  ['Reset password', 'Tetapkan semula kata laluan', '重置密码'],
  ['Account details and controls', 'Butiran dan kawalan akaun', '账户详情与管理'],
  ['Recent user activity', 'Aktiviti pengguna terkini', '近期用户记录'],
  ['No user changes yet.', 'Belum ada perubahan pengguna。', '暂无用户变更。'],
  ['No email set', 'E-mel belum ditetapkan', '未设置邮箱'],
  ['Never', 'Belum pernah', '从未'],
  ['Created', 'Dicipta', '创建于'],
  ['by', 'oleh', '操作人'],
  ['New post', 'Siaran baharu', '新建内容'],
  ['Create content', 'Cipta kandungan', '创建内容'],
  ['What would you like to post?', 'Apakah yang ingin anda siarkan?', '您想发布什么内容？'],
  ['Choose the format first. Both options use the same editor, preview and publishing steps.', 'Pilih jenis siaran dahulu. Kedua-duanya menggunakan editor, pratonton dan langkah penerbitan yang sama。', '先选择内容类型。两种类型共用相同的编辑、预览及发布流程。'],
  ['News & Insights', 'Berita & Panduan', '新闻与资讯'],
  ['Events', 'Acara', '活动'],
  ['Post a story', 'Siarkan berita', '发布文章'],
  ['Post an event', 'Siarkan acara', '发布活动'],
  ['Share an update, guide or announcement.', 'Kongsikan perkembangan, panduan atau pengumuman。', '分享动态、指南或公告。'],
  ['Add event details, a location and registration information.', 'Tambah butiran acara, lokasi dan maklumat pendaftaran。', '添加活动详情、地点及报名信息。'],
  ['Continue →', 'Teruskan →', '继续 →'],
  ['Stories', 'Berita', '文章'],
  ['Event entries', 'Senarai acara', '活动列表'],
  ['Choose a post to edit, or create a new one. Write it, preview it, then publish when it is ready.', 'Pilih siaran untuk disunting atau cipta yang baharu. Tulis, semak pratonton dan terbitkan apabila siap。', '选择一篇内容进行编辑，或创建新内容。撰写、预览，确认后再发布。'],
  ['+ New post', '+ Siaran baharu', '+ 新建内容'],
  ['No entries yet.', 'Belum ada siaran。', '暂无内容。'],
  ['Draft', 'Draf', '草稿'],
  ['Published', 'Diterbitkan', '已发布'],
  ['More actions & activity', 'Lagi tindakan & aktiviti', '更多操作与记录'],
  ['Activity record', 'Rekod aktiviti', '操作记录'],
  ['Duplicate this post', 'Duplikasi siaran ini', '复制此内容'],
  ['Preview draft', 'Pratonton draf', '预览草稿'],
  ['View on website', 'Lihat di laman web', '在网站上查看'],
  ['Edit', 'Sunting', '编辑'],
  ['No image', 'Tiada imej', '无图片'],
  ['Created by', 'Dicipta oleh', '创建人'],
  ['Published by', 'Diterbitkan oleh', '发布人'],
  ['Last edited by', 'Terakhir disunting oleh', '最后编辑人'],
  ['Private Post Admin preview for', 'Pratonton peribadi Post Admin untuk', 'Post Admin 内部预览：'],
  ['Imported', 'Diimport', '已导入'],
  ['Create a story', 'Cipta berita', '创建文章'],
  ['Create an event', 'Cipta acara', '创建活动'],
  ['Story', 'Berita', '文章'],
  ['Event', 'Acara', '活动'],
  ['New story', 'Berita baharu', '新文章'],
  ['New event', 'Acara baharu', '新活动'],
  ['Duplicate story', 'Duplikasi berita', '复制文章'],
  ['Duplicate event', 'Duplikasi acara', '复制活动'],
  ['Edit story', 'Sunting berita', '编辑文章'],
  ['Edit event', 'Sunting acara', '编辑活动'],
  ['Create a', 'Cipta', '创建'],
  ['story', 'berita', '文章'],
  ['event', 'acara', '活动'],
  ['News', 'Berita', '新闻'],
  ['← News', '← Berita', '← 新闻'],
  ['← Events', '← Acara', '← 活动'],
  ['Fill in the details, write your post, then preview it before publishing.', 'Isi butiran, tulis kandungan, kemudian lihat pratonton sebelum menerbitkannya。', '填写详情并撰写内容，发布前请先预览。'],
  ['Posting steps', 'Langkah penerbitan', '发布步骤'],
  ['Add content block', 'Tambah blok kandungan', '添加内容模块'],
  ['Details', 'Butiran', '详情'],
  ['Images', 'Imej', '图片'],
  ['Write', 'Tulis', '撰写'],
  ['Preview & publish', 'Pratonton & terbitkan', '预览与发布'],
  ['Step 1 · Post details', 'Langkah 1 · Butiran siaran', '第 1 步 · 内容详情'],
  ['What is this about?', 'Apakah tajuknya?', '这篇内容的主题是什么？'],
  ['Title', 'Tajuk', '标题'],
  ['A clear headline that works on archive cards and search results.', 'Tajuk yang jelas untuk kad senarai dan hasil carian。', '请填写清晰的标题，用于内容列表和搜索结果。'],
  ['Short summary', 'Ringkasan pendek', '简短摘要'],
  ['One or two sentences. This also becomes the search description.', 'Satu atau dua ayat. Ini juga digunakan sebagai huraian carian。', '填写一至两句话，也将用作搜索摘要。'],
  ['Publication date', 'Tarikh penerbitan', '发布日期'],
  ['Categories', 'Kategori', '分类'],
  ['Type a category, then press Enter', 'Taip kategori, kemudian tekan Enter', '输入分类后按 Enter'],
  ['Press Enter to add the next category. Up to eight categories.', 'Tekan Enter untuk menambah kategori. Maksimum lapan kategori。', '按 Enter 添加下一个分类，最多八个。'],
  ['Event start', 'Mula acara', '活动开始日期'],
  ['Event end', 'Tamat acara', '活动结束日期'],
  ['Local time', 'Waktu tempatan', '当地时间'],
  ['Venue', 'Tempat', '活动场地'],
  ['City / country', 'Bandar / negara', '城市／国家'],
  ['Registration link', 'Pautan pendaftaran', '报名链接'],
  ['Leave blank when the original announcement does not provide a date.', 'Biarkan kosong jika pengumuman asal tiada tarikh。', '原公告未提供日期时可留空。'],
  ['For example, 10:00–18:00', 'Contohnya, 10:00–18:00', '例如 10:00–18:00'],
  ['Show standard event details below the cover', 'Paparkan butiran acara di bawah foto utama', '在封面下显示标准活动详情'],
  ['Step 2 · Images', 'Langkah 2 · Imej', '第 2 步 · 图片'],
  ['Featured image', 'Imej pilihan dalaman', '内部预览图片'],
  ['This thumbnail appears only in Post Admin so staff can recognise the story. Visitors cannot see this file.', 'Imej kecil ini hanya dipaparkan dalam Post Admin untuk memudahkan staf mengenali siaran. Pelawat tidak dapat melihatnya。', '此缩略图仅在 Post Admin 中显示，方便员工识别内容。访客无法看到该文件。'],
  ['Current private featured image', 'Imej pilihan dalaman semasa', '当前内部预览图片'],
  ['Remove private featured image', 'Buang imej pilihan dalaman', '移除内部预览图片'],
  ['Upload private featured image', 'Muat naik imej pilihan dalaman', '上传内部预览图片'],
  ['Optional. Automatically resized to 1200 × 750 px WebP. Stored privately and shown only to signed-in Post Admin users.', 'Pilihan. Dikecilkan secara automatik kepada WebP 1200 × 750 px. Disimpan secara peribadi dan hanya dilihat oleh pengguna Post Admin yang log masuk。', '可选。自动调整为 1200 × 750 像素 WebP，私密存储，仅登录的 Post Admin 用户可见。'],
  ['Public story cover (optional)', 'Foto muka depan awam (pilihan)', '公开封面图（可选）'],
  ['This separate photo appears on the public News & Events card and article. Leave it empty when you do not want a public image.', 'Foto berasingan ini dipaparkan pada kad dan artikel Berita & Acara awam. Biarkan kosong jika tidak mahu imej awam。', '此图片会显示在公开的新闻与活动卡片和文章中。不需要公开图片时请留空。'],
  ['Current public story cover', 'Foto muka depan awam semasa', '当前公开封面图'],
  ['Remove public cover from the card and article', 'Buang foto muka depan daripada kad dan artikel', '从卡片和文章中移除公开封面'],
  ['Cover photo', 'Foto muka depan', '封面照片'],
  ['Upload a high quality image. The archive cover is always 1200 × 750 px (16:10); the full image remains available in the article. JPEG, PNG or WebP, up to 8 MB.', 'Muat naik imej berkualiti tinggi. Foto senarai sentiasa 1200 × 750 px (16:10); imej penuh masih boleh dilihat dalam artikel. JPEG, PNG atau WebP, sehingga 8 MB。', '请上传高清图片。列表封面固定为 1200 × 750 像素（16:10），文章内仍可查看完整图片。支持 JPEG、PNG 或 WebP，最大 8 MB。'],
  ['Cover photo description', 'Penerangan foto muka depan', '封面图片描述'],
  ['Describe the visible photo for accessibility.', 'Terangkan imej untuk aksesibiliti。', '请描述图片内容，以便辅助阅读。'],
  ['Cover crop preview', 'Pratonton pemotongan foto', '封面裁切预览'],
  ['Choose a cover photo to position it here', 'Pilih foto muka depan untuk diletakkan di sini', '选择封面照片后在此调整位置'],
  ['Zoom', 'Zum', '缩放'],
  ['Drag the image to position it in the 1200 × 750 px frame.', 'Seret imej untuk meletakkannya dalam bingkai 1200 × 750 px。', '拖动图片，在 1200 × 750 像素画框中调整位置。'],
  ['More cover options', 'Lagi pilihan foto muka depan', '更多封面选项'],
  ['Cover presentation', 'Paparan foto muka depan', '封面展示方式'],
  ['Automatic from photo shape', 'Automatik mengikut bentuk foto', '按图片比例自动选择'],
  ['Wide photo', 'Foto lebar', '横幅照片'],
  ['Square artwork', 'Imej segi empat', '方形图片'],
  ['Portrait poster', 'Poster menegak', '竖版海报'],
  ['Portrait posters stay fully visible, with event details below. Click any published image to enlarge it in a lightbox.', 'Poster menegak dipaparkan sepenuhnya, dengan butiran acara di bawah. Klik imej yang diterbitkan untuk membesarkannya。', '竖版海报会完整显示，活动详情位于下方。点击已发布图片可放大查看。'],
  ['Show public cover image at the top of the post', 'Paparkan foto muka depan di bahagian atas siaran', '在文章顶部显示公开封面图'],
  ['Step 3 · Article', 'Langkah 3 · Artikel', '第 3 步 · 正文'],
  ['Write your post', 'Tulis siaran anda', '撰写内容'],
  ['Start with the text below. A few short paragraphs are enough. Add photos, a gallery or a button only when you need them.', 'Mulakan dengan teks di bawah. Beberapa perenggan pendek sudah memadai. Tambah foto, galeri atau butang mengikut keperluan。', '从下方文字开始，几段简短内容即可。按需要添加照片、图库或按钮。'],
  ['Text', 'Teks', '文字'],
  ['Image', 'Imej', '图片'],
  ['Gallery', 'Galeri', '图库'],
  ['Button', 'Butang', '按钮'],
  ['Text and headings', 'Teks dan tajuk', '文字与标题'],
  ['Use ## for headings, - for lists, **bold**, and [text](https://example.com) for links.', 'Gunakan ## untuk tajuk, - untuk senarai, **tebal**, dan [teks](https://example.com) untuk pautan。', '使用 ## 添加标题、- 添加列表、**粗体**及 [文字](https://example.com) 添加链接。'],
  ['Move block up', 'Alihkan blok ke atas', '上移模块'],
  ['Move block down', 'Alihkan blok ke bawah', '下移模块'],
  ['Remove block', 'Buang blok', '移除模块'],
  ['Remove', 'Buang', '移除'],
  ['Current image', 'Imej semasa', '当前图片'],
  ['Upload or replace image', 'Muat naik atau ganti imej', '上传或替换图片'],
  ['Image description', 'Penerangan imej', '图片描述'],
  ['Describe the image for accessibility.', 'Terangkan imej untuk aksesibiliti.', '请描述图片内容，以便辅助阅读。'],
  ['Caption', 'Kapsyen', '图片说明'],
  ['Display width', 'Lebar paparan', '显示宽度'],
  ['Small · 45%', 'Kecil · 45%', '小 · 45%'],
  ['Medium · 70%', 'Sederhana · 70%', '中 · 70%'],
  ['Full article width', 'Lebar penuh artikel', '文章全宽'],
  ['Alignment', 'Penjajaran', '对齐方式'],
  ['Left', 'Kiri', '左对齐'],
  ['Centre', 'Tengah', '居中'],
  ['Right', 'Kanan', '右对齐'],
  ['Gallery columns', 'Lajur galeri', '图库列数'],
  ['2 columns', '2 lajur', '2 列'],
  ['3 columns', '3 lajur', '3 列'],
  ['Remove this image', 'Buang imej ini', '移除此图片'],
  ['Add gallery images', 'Tambah imej galeri', '添加图库图片'],
  ['Up to 20 images. Add descriptions and captions after saving.', 'Sehingga 20 imej. Tambah penerangan dan kapsyen selepas menyimpan。', '最多 20 张图片。保存后可添加描述和说明。'],
  ['Section title', 'Tajuk bahagian', '模块标题'],
  ['Detail rows', 'Baris butiran', '详情行'],
  ['One row per line, formatted as Label | Value. All values display as text.', 'Satu baris bagi setiap butiran, dalam format Label | Nilai. Semua nilai dipaparkan sebagai teks。', '每行填写一项，格式为“标签 | 内容”。所有内容均以文字显示。'],
  ['Button text', 'Teks butang', '按钮文字'],
  ['For example, Chat on WhatsApp or Register now.', 'Contohnya, Sembang di WhatsApp atau Daftar sekarang。', '例如“WhatsApp 咨询”或“立即报名”。'],
  ['Button link', 'Pautan butang', '按钮链接'],
  ['Paste a full https://wa.me/… or other website link.', 'Tampal pautan penuh https://wa.me/… atau laman web lain。', '粘贴完整的 https://wa.me/… 或其他网站链接。'],
  ['Appearance', 'Paparan', '外观'],
  ['Filled red', 'Merah penuh', '红色实心'],
  ['Outline', 'Garis luar', '描边'],
  ['Icon', 'Ikon', '图标'],
  ['No icon', 'Tiada ikon', '无图标'],
  ['Calendar', 'Kalendar', '日历'],
  ['Email', 'E-mel', '邮件'],
  ['Link', 'Pautan', '链接'],
  ['WhatsApp message', 'Mesej WhatsApp', 'WhatsApp 消息'],
  ['Optional. A WhatsApp button uses the post title when this is empty.', 'Pilihan. Jika kosong, butang WhatsApp menggunakan tajuk siaran。', '可选。留空时，WhatsApp 按钮会使用文章标题。'],
  ['Disable button after', 'Nyahaktifkan butang selepas', '按钮失效时间'],
  ['Malaysia time (UTC+8). Leave blank to keep the button active.', 'Waktu Malaysia (UTC+8). Biarkan kosong supaya butang kekal aktif。', '马来西亚时间（UTC+8）。留空则按钮持续有效。'],
  ['Hide additional content tools', 'Sembunyikan alat kandungan tambahan', '收起更多内容工具'],
  ['+ Add photos, gallery, details or buttons', '+ Tambah foto, galeri, butiran atau butang', '+ 添加照片、图库、详情或按钮'],
  ['+ Text', '+ Teks', '+ 文字'],
  ['+ Image', '+ Imej', '+ 图片'],
  ['+ Gallery', '+ Galeri', '+ 图库'],
  ['+ Details', '+ Butiran', '+ 详情'],
  ['+ Button', '+ Butang', '+ 按钮'],
  ['Images are optional. Each image opens in a lightbox; buttons can link to WhatsApp or any full https URL.', 'Imej adalah pilihan. Setiap imej boleh dibesarkan; butang boleh dipautkan ke WhatsApp atau URL https penuh。', '图片为可选项。点击图片可放大；按钮可链接到 WhatsApp 或完整的 https 网址。'],
  ['Source link (optional)', 'Pautan sumber (pilihan)', '来源链接（可选）'],
  ['Original source link', 'Pautan sumber asal', '原始来源链接'],
  ['Optional link to the original announcement.', 'Pautan pilihan kepada pengumuman asal。', '可填写原公告链接。'],
  ['Step 4 · Finish', 'Langkah 4 · Selesai', '第 4 步 · 完成'],
  ['Preview and publish', 'Pratonton dan terbitkan', '预览与发布'],
  ['Preview opens in a new tab. Save draft keeps the post private. Publish makes it visible on the PHP website.', 'Pratonton dibuka dalam tab baharu. Simpan draf untuk kekal peribadi. Terbitkan untuk memaparkannya di laman web PHP。', '预览会在新标签页打开。保存草稿仅供内部查看；发布后内容会显示在 PHP 网站上。'],
  ['Preview page ↗', 'Pratonton halaman ↗', '预览页面 ↗'],
  ['Save draft', 'Simpan draf', '保存草稿'],
  ['Move to draft', 'Alih ke draf', '转为草稿'],
  ['Publish post', 'Terbitkan siaran', '发布内容'],
  ['Publish post →', 'Terbitkan siaran →', '发布内容 →'],
  ['Save published changes', 'Simpan perubahan terbitan', '保存已发布的修改'],
  ['Save published changes →', 'Simpan perubahan terbitan →', '保存已发布的修改 →'],
  ['Preview ↗', 'Pratonton ↗', '预览 ↗'],
  ['Preview current changes ↗', 'Pratonton perubahan semasa ↗', '预览当前修改 ↗'],
  ['View saved version ↗', 'Lihat versi tersimpan ↗', '查看已保存版本 ↗'],
  ['Preview current changes without publishing', 'Pratonton perubahan tanpa menerbitkan', '预览当前修改，不发布'],
  ['Review the fields below. Select image files again before saving.', 'Semak medan di bawah. Pilih semula fail imej sebelum menyimpan。', '请检查下方字段。保存前需重新选择图片文件。'],
  ['Use up to eight categories.', 'Gunakan sehingga lapan kategori。', '最多添加八个分类。'],
  ['Please choose a valid cover image.', 'Sila pilih imej muka depan yang sah。', '请选择有效的封面图片。'],
  ['Could not prepare the cover image.', 'Imej muka depan tidak dapat disediakan。', '无法处理封面图片。'],
  ['Saved successfully. Preview the page or continue editing.', 'Berjaya disimpan. Lihat pratonton atau teruskan menyunting.', '保存成功。您可以预览页面或继续编辑。'],
  ['Password updated.', 'Kata laluan dikemas kini.', '密码已更新。'],
  ['Profile email updated.', 'E-mel profil dikemas kini.', '个人邮箱已更新。'],
  ['Pending user created. Approve access to send the notification email and allow sign-in.', 'Pengguna baharu menunggu kelulusan. Luluskan akses untuk menghantar e-mel pemberitahuan dan membenarkan log masuk.', '已创建待批准用户。批准后将发送通知邮件并允许登录。'],
  ['User access suspended.', 'Akses pengguna digantung.', '用户访问权限已停用。'],
  ['User role updated.', 'Peranan pengguna dikemas kini.', '用户角色已更新。'],
  ['Notification email saved.', 'E-mel pemberitahuan disimpan.', '通知邮箱已保存。'],
  ['Sign-in failed. Check your details or wait 15 minutes after repeated attempts.', 'Log masuk gagal. Semak maklumat anda atau tunggu 15 minit selepas percubaan berulang.', '登录失败。请检查信息；若多次失败，请等待 15 分钟再试。'],
  ['Current password is incorrect.', 'Kata laluan semasa tidak betul.', '当前密码不正确。'],
  ['Choose a different password of at least 12 characters and confirm it.', 'Pilih kata laluan lain sekurang-kurangnya 12 aksara dan sahkannya.', '请选择至少 12 个字符的新密码，并确认输入一致。'],
  ['Add a description for the cover photo.', 'Tambah penerangan untuk foto muka depan.', '请填写封面图片描述。'],
  ['Add at least one content block.', 'Tambah sekurang-kurangnya satu blok kandungan.', '请至少添加一个内容模块。'],
];

const adminLookup = {
  ms: new Map(adminTerms.map(([en, ms]) => [en, ms.replaceAll('。', '.')])),
  'zh-Hans': new Map(adminTerms.map(([en, , zh]) => [en, zh])),
};
const originalNodes = new WeakMap();
const originalAttributes = new WeakMap();
const adminLanguageKey = 'stf-post-admin-language';
let currentLanguage = 'en';
const originalPageTitle = document.title.split(' | STF Revenue Post Admin')[0];

function adminTranslateText(english) {
  return adminLookup[currentLanguage]?.get(english) || english;
}

function translateAdmin(root = document.body) {
  if (!root) return;
  const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
    acceptNode(node) {
      if (node.parentElement?.closest('textarea, script, style, code, pre, svg, [data-admin-content]')) return NodeFilter.FILTER_REJECT;
      return node.nodeValue?.trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
    },
  });
  const nodes = [];
  while (walker.nextNode()) nodes.push(walker.currentNode);
  for (const node of nodes) {
    if (!originalNodes.has(node)) originalNodes.set(node, node.nodeValue);
    const original = originalNodes.get(node);
    const trimmed = original.trim();
    const translated = adminTranslateText(trimmed);
    node.nodeValue = translated === trimmed ? original : original.replace(trimmed, translated);
  }
  const elements = [root, ...root.querySelectorAll('*')].filter(node => node.nodeType === Node.ELEMENT_NODE);
  for (const element of elements) {
    if (element.closest('textarea, script, style, template, [data-admin-content]')) continue;
    let saved = originalAttributes.get(element);
    if (!saved) { saved = {}; originalAttributes.set(element, saved); }
    for (const name of ['aria-label', 'placeholder', 'title']) {
      if (!element.hasAttribute(name)) continue;
      if (!(name in saved)) saved[name] = element.getAttribute(name);
      const original = saved[name];
      element.setAttribute(name, adminTranslateText(original));
    }
  }
}

function setAdminLanguage(language) {
  currentLanguage = ['en', 'ms', 'zh-Hans'].includes(language) ? language : 'en';
  document.documentElement.lang = currentLanguage;
  document.documentElement.dataset.adminLanguage = currentLanguage;
  try { localStorage.setItem(adminLanguageKey, currentLanguage); } catch (_) { /* Private browsing can block storage. */ }
  translateAdmin();
  for (const button of document.querySelectorAll('[data-admin-lang]')) {
    button.setAttribute('aria-pressed', String(button.dataset.adminLang === currentLanguage));
  }
  document.title = adminTranslateText(originalPageTitle) + ' | STF Revenue Post Admin';
}

window.stfAdminT = adminTranslateText;
window.stfTranslateAdmin = translateAdmin;
document.querySelectorAll('[data-admin-lang]').forEach(button => {
  button.addEventListener('click', () => setAdminLanguage(button.dataset.adminLang));
});
let savedLanguage = 'en';
try { savedLanguage = localStorage.getItem(adminLanguageKey) || 'en'; } catch (_) { /* Use English. */ }
setAdminLanguage(savedLanguage);
