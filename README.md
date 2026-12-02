# Grožio salonų paslaugų ir rezervacijų valdymo sistema
Saityno taikomųjų programų projektavimo (T120B165) projektas, KTU informatikos fakultetas.

**Autorė:** Lina Povilionytė, IFF-3/5

## Projekto aprašymas
Grožio salonų paslaugų ir rezervacijų valdymo sistema - REST API ir naudotojo sąsają turinti sistema, skirta grožio salonams, jų teikiamoms paslaugoms ir klientų rezervacijoms valdyti.

Pilnas uždavinio aprašymas (sistemos paskirtis, funkciniai reikalavimai,
architektūra, technologijos) pateiktas
[projekto Wiki](https://github.com/linapovilionyte/beauty-salon-booking/wiki)

## Naudojamos technologijos
- **Frontend:** React 19, TypeScript, Vite, Axios
- **Backend:** PHP 8.2+, Laravel 12
- **Duomenų bazė:** MariaDB / MySQL
- **Autentifikacija:** JWT (JSON Web Token)
- **API:** REST, OpenAPI
- **Testavimas:** Laravel PHPUnit testai, Postman
- **Kūrimo aplinka:** XAMPP

## Projekto struktūra
```
beauty-salon-booking/
├── backend/                  # Laravel REST API
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── routes/
│   └── tests/
├── frontend/                 # React naudotojo sąsaja
├── docs/
│   ├── openapi.yaml          # API dokumentacija
│   └── postman_collection.json
└── README.md
```

## Reikalavimai
Prieš paleidžiant projektą reikia įdiegti:
- PHP 8.2 arba naujesnę versiją;
- Composer;
- Node.js ir npm;
- MariaDB arba MySQL (galima naudoti XAMPP).

 ## Projekto paleidimas
 ### 1. Duomenų bazės paruošimas
 1. Paleisti MariaDB per XAMPP.
 2. Sukurti duomenų bazę pavadinimu `beauty_salon__booking`.
 3. Įsitikinti, kad duomenų bazė pasiekiama per `127.0.0.1:3306`.
### 2. Backend paruošimas
Atidaryti terminalą ir pereiti į backend katalogą:

`cd backend`

Įdiegti PHP priklausomybes: 

`composer install`

Sukurti aplinkos konfigūracijos failą:

`copy .env.example .env`

Atnaujinti `.env` failo duomenų bazės nustatymus:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=beauty_salon_booking
DB_USERNAME=root
DB_PASSWORD=
```
Sugeneruoti Laravel programos raktą:

`php artisan key:generate`

Sugeneruoti JWT pasirašymo raktą:

`php artisan jwt:secret`

Sukurti duomenų bazės lenteles ir įrašyti pradinius duomenis:

`php artisan migrate --seed`

Paleisti Laravel serverį:

`php artisan serve`

Backend API adresas:

`http://127.0.0.1.:8000/api`

### 3. Frontend paruošimas
Atidaryti kitą terminalo langą ir pereiti į frontend katalogą:

`cd frontend`

Įdiegti priklausomybes:

`npm install`

Paleisti kūrimo serverį:

`npm run dev`

Frontend pagal nutylėjimą pasiekiamas adresu:

`http://localhost:5473`

Frontend API užklausos siunčiamos į `http://127.0.0.1:8000/api`.

## Autentifikacija ir autorizacija
Sistemoje naudojama JWT pagrįsta autentifikacija.

Palaikomos funkcijos:
- naudotojo registracija ir prisijungimas;
- access token ir refresh token išdavimas;
- access token galioja 15 minučių;
- refresh token galioja 7 dienas;
- refresh token atnaujinimas ir ankstesnio token panaikinimas;
- atsijungimas ir tokenų panaikinimas.

Sistemoje numatytos trys naudotojų rolės:
- **admin** - gali valdyti salonus, paslaugas ir rezervacijas;
- **employee** - gali valdyti savo salonui priklausančias paslaugas ir rezervacijas;
- **client** - gali peržiūrėti ir valdyti savo rezervacijas.

Prieigos teisės tikrinamos pagal naudotojo rolę ir jam priklausančius išteklius.

## API dokumentacija ir testavimas
OpenAPI dokumentacija pateikta faile:

`docs/openapi.yaml`

Postman užklausų kolekcija pateikta faile:

`docs/postman_collection.json`

Norint paleisti backend automatinius testus, iš `backend` katalogo vykdyti:

`php artisan test`

Frontend kodo patikrinimui ir produkcinio build sukūrimui:
```
npm run lint
npm run build
```
