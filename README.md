# Web Shop 網路商城及進銷存系統

## 組員必讀

[第一次設定](#第一次設定) · [分工與整合](#分工與整合) · [檔案功能與分工](#檔案功能與分工) · [系統規格書](網路商城及進銷存系統規格書.md)

目前已建立專案骨架與資料庫連線。商城、會員及後台頁面仍是空檔，下方功能表供開發分工使用。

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
5. 開啟 http://localhost/web_shop/connection.php 測試。若 Apache 使用其他埠號，請調整網址。成功時回傳 HTTP 200 且畫面空白，可在瀏覽器開發者工具的「網路」分頁查看狀態碼。目前首頁仍是空檔。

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
- 決定如何確認付款（`PENDING` → `PAID`），以及取消、付款、出貨時誰負責更新預留量。可售量為 `stock_quantity - reserved_quantity`。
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
