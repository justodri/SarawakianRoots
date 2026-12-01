# M3 Catalogue Wireframes

**Project:** Sarawakian Roots  
**Owner:** Member 3  
**Status:** Week 1 draft for group review

Visual version: open `M3-Wireframes.html` in a browser.

## Shared page frame

Every screen uses the same responsive frame:

1. **Header:** brand at left; product search; Shop, Local sellers, Sign in, and Cart links. On narrow screens the links collapse into a menu.
2. **Main content:** page-specific content with clear headings and keyboard-accessible controls.
3. **Footer:** short project description and Explore/Account links.

## 1. Home page (`index.php`)

| Order | Area | Content and purpose |
|---|---|---|
| 1 | Header | Shared navigation and product search. |
| 2 | Hero | “Find something local” introduction, short description, and Browse the collection button. |
| 3 | Category shortcuts | Four tiles: Traditional food, Handicrafts, Souvenirs, and Pantry staples. Each links to a filtered catalogue. |
| 4 | Featured products | Three product cards with image, category, name, price, and detail link. |
| 5 | Seller callout | Short invitation for local makers to join. |
| 6 | Footer | Shared links and project description. |

**Desktop layout:** hero text and image side by side; category tiles in one row; three featured product cards in one row.  
**Mobile layout:** hero stacks vertically; category tiles use two columns; product cards stack in one column.

## 2. Product list (`catalog/index.php`)

| Order | Area | Content and purpose |
|---|---|---|
| 1 | Breadcrumb and title | Home → Shop, page heading, and short introduction. |
| 2 | Filter panel | Search term, category choices, and minimum/maximum price. |
| 3 | Result controls | Result count and sort selector. |
| 4 | Product grid | Responsive cards showing image, category, name, seller, price, and link to details. |
| 5 | Empty state | Clear message and suggestion to change the search when there are no matches. |
| 6 | Footer | Shared footer. |

**Desktop layout:** filter panel on the left; product grid on the right.  
**Mobile layout:** filters appear above results; cards use one or two columns depending on width.

## 3. Product details (`catalog/product.php`)

| Order | Area | Content and purpose |
|---|---|---|
| 1 | Breadcrumb | Home → Shop → Product name. |
| 2 | Product summary | Large image beside category, name, price, stock state, and quantity selector. |
| 3 | Cart action | Add to cart button. The form field names and endpoint must be aligned with M4 before connecting cart logic. |
| 4 | Seller panel | Seller name and short profile details, linked to the seller shop when that page is ready. |
| 5 | Description | Product description and other approved product information. |
| 6 | Footer | Shared footer. |

**Desktop layout:** image and summary sit side by side.  
**Mobile layout:** image appears above the summary and cart action.

## Data and integration notes

- Current page content uses sample PHP arrays to let the group review the layout before database integration.
- Confirm the `products`, `categories`, and seller field names with M1 before replacing sample arrays.
- Agree with M4 on the cart endpoint and product ID field before enabling Add to cart.
- Keep prices as Malaysian ringgit and display them consistently as `RM 0.00`.
- Preserve output escaping when sample values are replaced by database values.
