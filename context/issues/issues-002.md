Internal Server Error

Copy as Markdown
Illuminate\Database\QueryException
vendor/laravel/framework/src/Illuminate/Database/Connection.php:866
SQLSTATE[42S02]: Base table or view not found: 1146 Table 'freshfreeze.customer_addresses' doesn't exist (Connection: mysql, Host: 127.0.0.1, Port: 3306, Database: freshfreeze, SQL: select * from `customer_addresses` where `customer_addresses`.`user_id` in (1))

LARAVEL
13.48.0
PHP
8.5.12
UNHANDLED
CODE 42S02
500
GET
http://localhost:8000/account

Exception trace
1 previous exception
12 vendor frames

Illuminate\Database\Eloquent\Model->load(string)
app/Http/Controllers/Customer/CustomerProfilePageController.php:21

16        $customer = $request->user();
17        $profile = null;
18        $addresses = [];
19
20        if ($customer !== null && $customer->isCustomer() && $customer->is_active) {
21            $customer->load('addresses');
22            $profile = (new CustomerProfileResource($customer))->resolve();
23            $addresses = CustomerAddressResource::collection($customer->addresses)->resolve();
24        }
25
26        return Inertia::render('customer/Profile', [
27            'profile' => $profile,
28            'addresses' => $addresses,
29            'deliveryZones' => DeliveryZones::all(),
30        ]);
31    }
32}
33
61 vendor frames

Illuminate\Foundation\Application->handleRequest(object(Illuminate\Http\Request))
public/index.php:20

1 vendor frame

Previous exception
PDOException
SQLSTATE[42S02]: Base table or view not found: 1146 Table 'freshfreeze.customer_addresses' doesn't exist


Queries
1-3 of 3
mysql
select * from `sessions` where `id` = 'FPEdaiHKBi7Hnjay27zdyWjq4qtpfa4gYJNfdIPP' limit 1
3.39ms
mysql
delete from `sessions` where `last_activity` <= 1797925253
0.99ms
mysql
select * from `users` where `id` = 1 limit 1
1.25ms
Headers
host
localhost:8000
connection
keep-alive
sec-ch-ua-platform
"Linux"
x-xsrf-token
eyJpdiI6IkY1MFh2SjllU3QvZFJXS0kzVGhiM0E9PSIsInZhbHVlIjoiOFpWeFVwY2tnZUJRRldKTTVjVTJPMzJXQ3R2amlsdkJLVDBLMnZ5SWJDZ3AxdElwRXR3a2R3UnFWTVpyTDNscUI4NTlYdnlyWXlEblQ2OXlMWk4za3U1SzBYZTFXUFRqbk05dnVXeEV3eUUwM1pxcE91TXBjdHBIQkxuNmt4VE0iLCJtYWMiOiIxNTcwMzE1MjAzMzlkM2Q4MTllMmQxOGU2NWZhMWNiODQ0YjI1NGM5MTA5MzI2NWU4Mjc1OTZhZGJjZTIzZWJiIiwidGFnIjoiIn0=
x-inertia-version
97781087d929d2079653c842f7c57908
sec-ch-ua
"Google Chrome";v="159", "Not/A)Brand";v="8", "Chromium";v="159"
x-inertia
true
sec-ch-ua-mobile
?0
x-requested-with
XMLHttpRequest
user-agent
Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36
accept
text/html, application/xhtml+xml
sec-fetch-site
same-origin
sec-fetch-mode
cors
sec-fetch-dest
empty
referer
http://localhost:8000/track-order
accept-encoding
gzip, deflate, br, zstd
accept-language
en-US,en;q=0.9
cookie
appearance=system; XSRF-TOKEN=eyJpdiI6IkY1MFh2SjllU3QvZFJXS0kzVGhiM0E9PSIsInZhbHVlIjoiOFpWeFVwY2tnZUJRRldKTTVjVTJPMzJXQ3R2amlsdkJLVDBLMnZ5SWJDZ3AxdElwRXR3a2R3UnFWTVpyTDNscUI4NTlYdnlyWXlEblQ2OXlMWk4za3U1SzBYZTFXUFRqbk05dnVXeEV3eUUwM1pxcE91TXBjdHBIQkxuNmt4VE0iLCJtYWMiOiIxNTcwMzE1MjAzMzlkM2Q4MTllMmQxOGU2NWZhMWNiODQ0YjI1NGM5MTA5MzI2NWU4Mjc1OTZhZGJjZTIzZWJiIiwidGFnIjoiIn0%3D; laravel-session=eyJpdiI6Ik5hYWpkNVZTV1l2c05vM3lsZER5eVE9PSIsInZhbHVlIjoiVElqREZMYkxzUmUxNmF6Rk9oTXM3R1RyVFhpVVJDOEh4ZnhBU1ZmWlhxbnBiSGlPUDdybmJuRFFPbC9ybTB4VXZndlA0dVJlNUZpd25hUDlEcENXV3RScTBWZlBwRkloNWp3dkZRUUVVNnpQVkNJM3Y3MGhQTXhaNnRtejNNakUiLCJtYWMiOiI0YWE5YzdmNGY5MGYyOTI0YmQ0YTk2NThlMjQyNzNhMjZkNmFlNDM0MmU4ODIxNmUwNzNjN2QxMjAwNGI4MGEwIiwidGFnIjoiIn0%3D
Body
// No request body
Routing
controller
App\Http\Controllers\Customer\CustomerProfilePageController@show
route name
account
middleware
web
Routing parameters
// No routing parameters

## Resolution (2026-12-22)

- Cause: Unit 007 migration `2026_12_22_092000_create_customer_addresses_table` was pending on the local MySQL database.
- Fix: Ran `php artisan migrate --force` locally; migration applied successfully and `GET /account` can now load `customer_addresses`.
- Note: After pulling Unit 007 changes, run `php artisan migrate` before using authenticated customer profile/address pages.
