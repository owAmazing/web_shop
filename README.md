# Web Shop 網路商城及進銷存系統

## 組員必讀

[第一次設定](#第一次設定) · [分工與整合](#分工與整合) · [檔案功能與分工](#檔案功能與分工) · [系統規格書](網路商城及進銷存系統規格書.md)

已實作商品瀏覽、會員與角色權限、購物車、結帳建單、會員中心、管理員後台、進銷存及模擬付款確認。未串接實際金流。

## 系統整合測試

在 Windows 專案根目錄使用 PowerShell，需有 Node.js 22 以上、Chrome 及安裝於 C:\xampp 的 PHP 和 MariaDB。第一次執行或清空暫存目錄後，先執行第一行安裝測試工具。

```powershell
npm.cmd install --prefix "$env:TEMP\shop-browser-qa" --no-audit --no-fund --ignore-scripts playwright-core@1.56.1
$env:NODE_PATH="$env:TEMP\shop-browser-qa\node_modules"
node tests/integration.cjs
```

[瀏覽器測試](tests/integration.cjs) 會在暫存目錄建立獨立站台和資料庫，使用本機臨時連接埠，不使用個人連線設定。成功後自動清理，失敗時列出保留的測試目錄供排查。

### 2026-12-31 驗收紀錄

| 測試 | 結果 |
|---|---|
| 連續匯入兩次 seed.sql | 維持 10 件商品 |
| 管理員新增商品、上傳圖片、建立規格、上下架 | 上架後可查，下架後回傳 404 |
| 375px 訪客搜尋覆盆莓、篩選 500g、註冊登入與結帳 | 預選 500g，兩件合計 NT$700 |
| 1280px 後台退回付款、消費者重送、管理員確認 | 預留量維持 2，實體庫存維持 5 |
| 入庫與出貨重複提交 | 入庫只加 5，出貨只扣 2，最後實體 3、預留 0 |
| 確認收貨、另筆立即購買後取消 | 首筆已完成，另筆預留量釋放 |
| 角色與訂單隔離 | 消費者進入後台回傳 403，查詢他人訂單回傳 404 |

測試涵蓋上述流程的 Chrome 操作、部分頁面的橫向溢位、資源載入及執行錯誤。尚未涵蓋實體手機、其他瀏覽器、多人同時搶購、真實付款或正式寄信。規格書提及的熱門搜尋詞排行與常用收件地址清單尚未提供，目前有商品名稱建議及會員姓名、手機預填。

## 付款與訂單管理驗收

新資料庫使用最新版 web_shop.sql。既有資料庫若 Orders 尚無 submitted_at 欄位，請先備份，在 phpMyAdmin 選取 web_shop，匯入 [migrations/payment_review.sql](migrations/payment_review.sql) 一次。

1. 消費者在 [我的訂單](http://localhost/web_shop/user/orders.php) 開啟待付款訂單，提交模擬付款。進入待確認收款（REVIEW）後不能取消。
2. 管理員從 [訂單管理](http://localhost/web_shop/admin/orders.php?status=REVIEW) 查看明細。退回後消費者可重新付款或取消。確認後訂單轉為已付款，系統記錄確認人及時間。這兩個動作都不扣庫存。
3. 倉儲人員從 [銷貨出貨](http://localhost/web_shop/inventory/sales.php) 核對商品後確認出貨，此時實體庫存和預留量同步減少。
4. 消費者在訂單明細按「確認已收貨，完成訂單」。倉儲及管理員可從已完成清單查詢。

## 購物車驗收

1. 先用購物車為空的消費者帳號加入 2 件柳橙 250g，再登出。訪客應看不到會員購物車內容。
2. 訪客加入 2 件柳橙 250g、1 件柳橙 500g，從 [購物車](http://localhost/web_shop/cart.php) 前往結帳，用同一帳號登入。依 seed.sql 的價格，應看到 4 件 250g 和 1 件 500g，合計 NT$ 500。
3. 返回購物車，將 250g 改為 3 件並按更新，合計應為 NT$ 415。移除 250g 後應剩 NT$ 160。
4. 訪客購物車由 PHP Session 暫存，Session 失效後清空。消費者登入時合併到 Carts 與 CartItems。若合併後數量超過可售量，需調整數量或移除商品才能繼續。下架、售完與超量商品不列入合計。
5. 「立即購買」會將所選規格加入購物車，並前往整車確認。加入購物車不會預留或扣除庫存。

## 結帳與訂單

以消費者身分填寫收件資訊，選擇一般或低溫宅配，以及銀行轉帳或信用卡。目前兩種配送都免運，付款為模擬操作，不實際扣款。只有最近開啟的結帳表單可以送出。

送出時會重新檢查商品、價格、數量及庫存。建單成功後會清空會員購物車，建立待付款訂單並增加 reserved_quantity，實體庫存 stock_quantity 不變。

## 會員中心與取消訂單

1. 消費者可在 [會員中心](http://localhost/web_shop/user/profile.php) 修改姓名與手機，登入信箱維持唯讀。修改後會套用到下次結帳，已建立的訂單保留原收件資訊。
2. 變更密碼時需要目前密碼。成功後保留本次登入，其他裝置下次存取時需重新登入，原有重設連結會失效。
3. 在 [我的訂單](http://localhost/web_shop/user/orders.php) 依狀態篩選，進入待付款訂單明細，展開「取消訂單」並確認。取消會釋放整筆訂單的預留量，實體庫存不變。取消後無法復原，目前未設定逾時自動取消。

## 忘記密碼

新資料庫直接使用 web_shop.sql。既有資料庫若 Users 尚無 reset_hash 和 reset_expires，請先備份，再選取 web_shop 匯入 migrations/password_reset.sql 一次。

在 connection.local.php 設定 `$shopUrl` 為商城根網址（本機預設 http://localhost/web_shop，正式站用 HTTPS），並設定 `$mailFrom` 為郵件服務允許的寄件信箱。請勿將個人設定提交至 Git。

Windows XAMPP 本機測試可將 Mailpit v1.35.1 的 mailpit.exe 放在 `%LOCALAPPDATA%\web_shop\mailpit-1.35.1`，在 connection.local.php 加入 `$useMailpit = true;`。每次電腦重開後，從專案根目錄執行 `.\tools\start_mailpit.ps1`。本商城會將重設信送到 127.0.0.1:1025，請在 [本機收件匣](http://127.0.0.1:8025/) 查看。任何可存取此收件匣的人都能看到重設連結，僅限開發測試使用。正式站請停用此選項並改接實際寄信服務，避免在存取紀錄保留重設網址的查詢參數。

從登入頁選擇「忘記密碼」，以註冊信箱申請連結。每個帳號每分鐘限一次，最新連結有效 30 分鐘。重設成功後請重新登入。若送信失敗，請查看 PHP 錯誤日誌的 password reset mail delivery failed。

## 會員與角色測試

完成資料庫設定後，從 [註冊頁](http://localhost/web_shop/register.php) 建立消費者帳號。登入後點選導覽列姓名即可查看會員中心或登出。只有具備多個角色的帳號會看到切換身分選項。

僅限本機開發資料庫，在專案根目錄執行以下 PowerShell 指令，可建立四個測試帳號。每個新帳號的隨機密碼只顯示一次，請妥善保存。重跑會略過已存在的信箱，不會變更既有權限。

```powershell
& C:\xampp\php\php.exe tools/create_test_users.php
```

| 信箱 | 身分 |
|---|---|
| customer@example.test | 消費者 |
| warehouse@example.test | 倉儲人員 |
| manager@example.test | 管理員 |
| multi@example.test | 三種角色，預設消費者 |

以 multi@example.test 登入，從姓名選單切換身分。消費者直接開啟 admin/index.php 應收到 403，切換為管理員後可進入管理員首頁。登出後再次開啟後台應轉至登入頁。

共用入口 includes/functions.php 會啟動 Session。使用 currentUser() 取得會員資料與 roles，未登入時回傳 null。Session 的 user_id 和 role 分別儲存會員編號與目前身分。開發後台時請保留伺服器端 requireRole() 檢查，現有頁面由 includes/section.php 統一執行。

## 商品瀏覽測試

1. 使用 PHP 8.2 以上及 mysqli。完成下方第一次設定後，在 phpMyAdmin 選取開發用的 web_shop 資料庫，匯入 [seed.sql](seed.sql)。已有資料表時只需匯入 seed.sql。請保留 template/Fruitables/img 圖片目錄。
2. 測試腳本新增 10 件商品和 20 個規格。若已存在 market@example.test 供應商，腳本會跳過新增。測試庫存直接寫入 SKU，沒有對應進貨紀錄。
3. 開啟 [商城首頁](http://localhost/web_shop/)，測試分頁、分類與價格排序。搜尋「蘋果」測試切換圖片，搜尋「紅覆盆莓」切換 500g 確認售完提示。尚無銷量時首頁顯示本日推薦。

1. 先取得專案與協作權限，依下方步驟設定本機。到 [連線測試頁](http://localhost/web_shop/test_connection.php) 確認資料庫為 `web_shop`，共 14 張表。對外展示前移除測試頁。
2. 建表腳本只預先加入 `CUSTOMER`、`INVENTORY_STAFF`、`ADMIN` 三種角色。尚無預設登入帳號、商品或訂單。
3. 每人的本機資料庫和上傳圖片各自獨立。Git 不會同步 MySQL 內的資料。分享壓縮檔時請手動排除 `connection.local.php`，避免洩漏密碼。

## 開發環境

組員可以使用 XAMPP 或 AppServ。建議全組先以本機已驗證語法的 PHP 8.2 為共同基準，啟用 mysqli 擴充套件。若課堂或部署主機指定其他版本，請以該版本為準，並在該版本測試後再合併。

## 第一次設定

1. 將專案放在 Apache 網站根目錄下的 web_shop 資料夾(建立一個新的出來)。常見位置為 XAMPP 的 C:\xampp\htdocs\web_shop 或 AppServ 的 C:\AppServ\www\web_shop。
2. 啟動 Apache 和 MySQL 或 MariaDB。在 phpMyAdmin 的伺服器層級匯入 web_shop.sql。腳本會建立並選用 web_shop，僅適用於第一次建置空資料庫。已有資料時請勿重複匯入。
3. 在專案根目錄複製 connection.example.php，將副本命名為 connection.local.php。已有本機設定就跳過複製。
4. 在副本填入自己的主機、帳號、密碼、資料庫連接埠與資料庫名稱。範例的 root 和空密碼只是佔位值。連接埠請填 MySQL 的埠號，通常是 3306。
5. 開啟 http://localhost/web_shop/connection.php 測試。若 Apache 使用其他埠號，請調整網址。成功時回傳 HTTP 200 且畫面空白，可在瀏覽器開發者工具的「網路」分頁查看狀態碼。

## 共用連線

提交 connection.php、connection.example.php、.gitignore 和 README.md。個人帳密只放在 connection.local.php，Git 會忽略這個檔案。新增設定欄位時同步更新範例並通知組員補上。

根目錄頁面使用以下寫法取得 mysqli 連線 $link。

```php
require_once __DIR__ . '/connection.php';
```

在 admin、inventory 或 user 下一層的頁面改用 `require_once __DIR__ . '/../connection.php';`。

## PHP 版本與排錯

在網站根目錄暫時建立 version.php，透過瀏覽器開啟，確認 Apache 實際載入的 PHP 版本和 mysqli 狀態，確認後刪除該檔。

```php
<?php
echo PHP_VERSION, ' / mysqli ', extension_loaded('mysqli') ? 'ON' : 'OFF';
```

遇到 Parse error 時先比對組員的版本。若無法統一環境，請用全組最低版本支援的語法，並在該版本執行測試。PHP 起始標籤統一使用 `<?php`，避免依賴短標籤設定。

提交前在專案根目錄用 PowerShell 檢查語法。AppServ 使用者請把第一行改成自己的 php.exe 路徑，確認命令列版本與網站一致。

```powershell
$php = 'C:\xampp\php\php.exe'
& $php -v
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & $php -l $_.FullName }
```

語法檢查通過後仍需用瀏覽器測試修改的功能。若連線失敗，請檢查資料庫服務與本機設定，並查看 PHP 錯誤日誌中的 MySQL 錯誤碼。

## 分工與整合

| 模組 | 負責人 | 交付日 | 驗收重點 |
|---|---|---|---|
| 共用元件與登入 | 待填 | 待填 | 未授權者直接輸入後台網址也無法進入 |
| 商品與帳號管理 | 待填 | 待填 | 商品上架後前台可查，停用帳號無法登入 |
| 商城與購物車 | 待填 | 待填 | 訪客選購後登入，購物車正確合併 |
| 結帳與會員 | 待填 | 待填 | 金額正確，會員只能查看自己的訂單 |
| 進銷存 | 待填 | 待填 | 重複確認入庫或出貨不會重複加扣庫存 |

### 開工前確認

- 約定登入 Session 的會員 ID、目前角色、可用角色欄位與共用權限檢查函式。
- 付款流程為 `PENDING` → `REVIEW` → `PAID`。取消釋放預留量，出貨扣減實體庫存及預留量。可售量為 `stock_quantity - reserved_quantity`。
- 建議另備 `seed.sql`、匯入順序及虛構測試帳號說明。準備兩位消費者、倉儲人員、管理員、供應商、商品分類、至少兩種 SKU（商品規格的庫存單位）及對應圖片。

### 提交與展示前檢查

- [ ] 分享儲存庫連結與協作權限，附規格書、SQL、欄位對照表、連線範本和版型，填寫分工表及整合日期。
- [ ] 開工前同步最新版本，建議每項功能開獨立分支。修改共用元件前先與相關組員協調。
- [ ] 修改資料表時同步更新 SQL 與 CSV，提供既有資料庫的增量 SQL 和執行順序，更新前先備份。
- [ ] 執行 PHP 語法檢查及瀏覽器測試。用 `git status --short` 和 `git diff --cached` 確認提交內容不含個人設定。交付時註明修改頁面、資料庫變更及測試結果。
- [ ] 整合測試從零庫存開始，入庫 5 件、下單 2 件、確認付款並出貨。若無其他訂單，實體庫存應為 3 件，預留量為 0，會員看到「已出貨」。

## 檔案功能與分工

### 前台與帳號（根目錄）

| 檔案或目錄 | 功能 |
|---|---|
| `index.php` | 首頁、搜尋欄、分類入口與上架商品 |
| `category.php` | 依多層分類瀏覽、篩選價格及排序 |
| `search.php` | 依關鍵字搜尋並篩選商品 |
| `product.php` | 顯示圖片、規格、價格與可售量，提供加入購物車及立即購買 |
| `cart.php` | 暫存訪客購物車、讀寫會員品項、調整數量與計算小計 |
| `checkout.php` | 驗證會員、收件與付款資料，重新核價和檢查庫存，建立訂單及明細 |
| `register.php` | 驗證信箱、儲存密碼雜湊並指派消費者角色 |
| `login.php` | 驗證帳密與啟用狀態、載入角色並合併購物車 |
| `logout.php` | 清除登入與角色資訊，返回首頁 |
| `switch_role.php` | 驗證角色授權後切換身分並導向對應首頁 |

### 會員中心（user/）

| 檔案或目錄 | 功能 |
|---|---|
| `profile.php` | 維護姓名與電話 |
| `orders.php` | 查詢自己的歷次訂單並依狀態篩選 |
| `order_detail.php` | 核對訂單歸屬，顯示成交明細、收件資料與進度 |

### 管理後台（admin/）

使用管理員帳號登入，或從姓名選單切換至管理員，開啟 [營運總覽](http://localhost/web_shop/admin/index.php)。開發用帳號建立方式見「會員與角色測試」。

1. 從分類管理新增主分類或子分類，排序數字小的優先顯示。
2. 新增商品時需選擇已有的供應商。範例資料 seed.sql 已附供應商。商品預設下架，圖片接受 JPG、PNG、WebP，每張最多 2 MB，整批仍受 PHP 上傳限制。上傳目錄 assets/uploads/ 不透過 Git 同步，移除圖片只解除商品關聯。
3. 在規格管理填寫唯一料號、規格（例如 `{"包裝":"250g"}`）、售價、成本、初始庫存。儲存後回商品列表上架。編輯規格不會改動庫存。
4. 在帳號與角色頁搜尋姓名或信箱，可啟用、停用及調整角色。不可停用自己的帳號或移除自己的管理員角色。
5. 儀表板的待確認收款入口可開啟訂單管理。後台使用本機 Tabler 1.8.6 樣式，授權見 template/tabler--tabler-core-1.8.6/LICENSE。

| 檔案或目錄 | 功能 |
|---|---|
| `index.php` | 分類、商品與帳號管理入口 |
| `categories.php` | 維護分類及上下層關係 |
| `products.php` | 查詢商品、切換上下架及進入編輯頁 |
| `product_form.php` | 編輯名稱、分類、說明與圖片，將相對路徑存入 ProductImages.image_url |
| `product_skus.php` | 維護料號、規格、售價、成本與初始庫存 |
| `users.php` | 查詢帳號、角色與啟用狀態 |
| `user_form.php` | 編輯帳號、停用或啟用帳號、指派及移除角色 |

### 進銷存（inventory/）

使用倉儲人員帳號，或從姓名選單切換為倉儲人員，進入 [倉儲總覽](http://localhost/web_shop/inventory/index.php)。

1. 在供應商頁維護聯絡資料。只有未被商品及採購單引用的供應商可刪除。
2. 建立採購單時選擇供應商並按「載入商品」。可搜尋商品名稱、SKU 代碼與規格。輸入數量即可加入，清空數量即可移除。每張最多 200 個規格。若尚無商品，請先由管理員為該供應商建立商品及規格。
3. 建立草稿後核對明細並按「確認入庫」。此時才增加實體庫存，並以此次入庫單價更新 SKU 成本。歷次採購成本保留在採購明細。
4. 銷貨出貨可查詢已付款、已出貨及已完成訂單。確認出貨時同步扣減實體庫存與預留量，可售量不變。
5. 重複確認同一張單據不會重複加扣庫存。若任一項庫存或預留量不足，整筆出貨會撤回，請先查核庫存。

| 檔案或目錄 | 功能 |
|---|---|
| `index.php` | 採購、供應商、待出貨與庫存入口 |
| `suppliers.php` | 查詢供應商及聯絡資料 |
| `supplier_form.php` | 新增或修改供應商 |
| `purchases.php` | 查詢採購單及入庫狀態 |
| `purchase_form.php` | 選擇供應商、SKU、數量及單價，建立採購草稿 |
| `purchase_detail.php` | 驗收後增加庫存並記錄成本，DRAFT 轉為 IN_STOCK |
| `sales.php` | 列出已付款待出貨訂單 |
| `sale_detail.php` | 核對揀貨明細，出貨扣減實體庫存，PAID 轉為 SHIPPED |
| `stock.php` | 查詢各 SKU 的成本、實體庫存、預留量及可售量 |

### 共用元件（includes/）

| 檔案或目錄 | 功能 |
|---|---|
| `auth.php` | 驗證登入與角色權限，受限頁面讀寫前都要檢查 |
| `functions.php` | 共用金額格式、輸出轉義及可售量計算 |
| `header.php` | 頁首、導覽列、樣式與登入資訊 |
| `sidebar.php` | 依角色顯示後台選單 |
| `footer.php` | 頁尾與共用腳本 |

### 樣式、互動與圖片

| 檔案或目錄 | 功能 |
|---|---|
| `assets/css/shop.css` | 商城與會員中心響應式樣式 |
| `assets/css/dashboard.css` | 後台選單、表格與表單樣式 |
| `assets/js/shop.js` | 導覽、搜尋建議與篩選 |
| `assets/js/product.js` | 切換圖片與規格，更新價格及數量上限 |
| `assets/js/cart.js` | 修改數量、移除品項及更新小計 |
| `assets/js/checkout.js` | 檢查表單、切換配送付款選項及顯示總額 |
| `assets/js/dashboard.js` | 後台選單、動態採購明細及操作確認 |
| `template/Fruitables/` | 前台版型參考 |
| `template/tabler--tabler-core-1.8.6/` | 後台版型參考 |
| `uploads/products/` | 規劃中的商品圖目錄，例如 uploads/products/item01.jpg |

### 資料庫與開發文件

| 檔案或目錄 | 功能 |
|---|---|
| `connection.php` | 建立共用 mysqli 連線並設定 utf8mb4 |
| `connection.example.php` | 組員複製用的連線範本 |
| `connection.local.php` | 本機設定，禁止提交 |
| `.gitignore` | 排除本機帳密檔案 |
| `test_connection.php` | 顯示連線結果、資料庫及資料表清單 |
| `web_shop.sql` | 首次建立資料庫、14 張表和角色 |
| `web_shop.csv` | 欄位、型別與關聯對照表 |
| `網路商城及進銷存系統規格書.md` | 角色權限、流程與資料設計 |
| `README.md` | 環境建置、分工與驗收說明 |

.\tools\start_mailpit.ps1
127.0.0.1:8025/
