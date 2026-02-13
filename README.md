<div align="center">
<img width="1200" height="475" alt="GHBanner" src="https://github.com/user-attachments/assets/0aa67016-6eaf-458a-adb2-6e31a0763ed6" />
</div>

# FSSAI CRM (PHP)

Ye repo me PHP-based CRM app ready hai. Ye app standalone bhi chal sakta hai aur existing PHP website ke saath integrate bhi ho sakta hai.

## Local Run (PHP)

**Prerequisites:** PHP 8+ installed

1. PHP server start karo:
   `php -S localhost:8000 -t .\php`
2. Browser me open karo:
   `http://localhost:8000/`

## Integration Guide (Step by Step)

### Option A: Sub-folder Integration (Recommended)

1. Apni live website ke root me jao (usually `public_html` ya `www`).
2. Wahan `crm` naam ka folder banao.
3. Is repo ka `php` folder ka sara content `public_html/crm` me copy karo.
4. Browser me check karo:
   `https://your-domain.com/crm/`
5. Apni main website me link add kar do:
   `/crm/`

### Option B: Iframe Integration (Quick Jugad)

1. Pehle Option A ke steps follow karke `/crm/` deploy karo.
2. Jis page me embed karna hai wahan ye iframe add karo:

```html
<iframe src="https://your-domain.com/crm/" style="width:100%; height:100vh; border:0;"></iframe>
```

## Data Storage

- Agar server par `pdo_sqlite` enabled hai to data `php/data/crm.sqlite` me save hoga.
- Nahi hai to fallback JSON mode use hoga: `php/data/users.json` aur `php/data/leads.json`.
