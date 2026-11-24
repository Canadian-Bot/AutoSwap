<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'title' => 'Tokunbo vs Nigerian Used: which should you buy?',
                'excerpt' => 'Foreign-used cars cost more upfront but often have fewer hidden repairs. Here is how to weigh price, history and paperwork.',
                'days' => 3,
                'body' => <<<'MD'
"Tokunbo" (foreign used) cars are imported second-hand, usually from the US, Canada or Europe. "Nigerian used" cars have already been registered and driven locally.

## Tokunbo: the case for

- **Usually better condition.** Roads abroad are kinder, and many cars come with service records.
- **Fewer local "touches".** Less chance of a mechanic having swapped parts with cheaper alternatives.
- **Verifiable history.** You can run the VIN on CARFAX or AutoCheck to see accidents, flood damage and mileage.

## Tokunbo: the catches

- **Higher price**, driven by the exchange rate and import duty.
- **Duty papers must be genuine.** Ask for the customs papers and check them on the Nigeria Customs Service portal.
- **Salvage titles.** Some imports were written off abroad and rebuilt. The VIN report will show this.

## Nigerian used: the case for

- **Cheaper**, often 30–45% less than a Tokunbo of the same year.
- **Parts and fixes are known.** The seller can tell you what has been replaced.

## Nigerian used: the catches

- **Harder to verify mileage.** Odometers are sometimes rolled back.
- **Wear from local roads**: suspension, shocks and the underbody take a beating.

## Our take

If your budget allows, a Tokunbo with a clean VIN report is the safer bet. If you're buying Nigerian used, budget for a thorough inspection and a suspension refresh, and use the AutoSwap price guide to make sure you're not overpaying.
MD,
            ],
            [
                'title' => 'Pre-purchase inspection checklist (print this)',
                'excerpt' => 'Twenty minutes with this checklist and a trusted mechanic can save you millions of naira. Bring it to every viewing.',
                'days' => 9,
                'body' => <<<'MD'
Never buy a car on photos alone. Book a viewing in daylight, bring a mechanic you trust, and go through this list.

## Paperwork first

1. Vehicle licence, proof of ownership and roadworthiness are current and in the seller's name.
2. For Tokunbo cars: genuine customs duty papers.
3. The VIN on the papers matches the VIN on the dashboard, door pillar and engine bay.

## Body and frame

- Look along the panels for ripples and mismatched paint, which are signs of accident repair.
- Check the boot floor and under the carpets for rust or water marks (flood damage).
- Uneven gaps between doors and panels suggest a bent frame.

## Engine and gearbox

- Start the engine **cold**. Listen for knocking and watch the exhaust smoke (blue = oil, white = coolant).
- Check the oil: it should not look milky.
- On an automatic, shifts should be smooth with no slipping or delay.

## Test drive

- Drive on a rough road and a smooth one. Listen for knocks from the suspension.
- Brake firmly: the car should stop straight without pulling.
- Check the AC, all windows, lights and the dashboard warning lights.

## Before you pay

Use AutoSwap's **deposit** option to reserve the car while you finish checks, and never pay cash to a stranger in a car park.
MD,
            ],
            [
                'title' => 'How car swapping works on AutoSwap',
                'excerpt' => 'Trade your car for another and settle the difference with a cash top-up. Here is the step-by-step, from estimate to handover.',
                'days' => 14,
                'body' => <<<'MD'
Swapping lets you upgrade (or downsize) without first selling your car at a loss.

## 1. Know your car's value

Use the **swap value checker** on the home page. It estimates your car's value from similar listings and shows cars open to swap in your range.

## 2. List your car

Your own active listing is what you offer in a swap, so list it with honest photos and details.

## 3. Make a swap offer

On a car marked **Open to swap**, choose *Make offer → Swap*. Pick your listing and add a cash top-up if needed, stating who pays it:

- **You pay** when the other car is worth more.
- **The seller pays** when your car is worth more.

## 4. Inspect both cars

Both parties should inspect each other's car and paperwork. Don't skip this because it's a swap.

## 5. Settle the top-up and hand over

If you're paying a top-up, pay it through AutoSwap with Paystack so there's a record. Exchange keys, papers and a signed change-of-ownership letter on the same day.
MD,
            ],
            [
                'title' => '7 ways to avoid car scams in Nigeria',
                'excerpt' => 'From "pay for delivery from the port" to cloned papers, these are the scams we see most, and how to spot them early.',
                'days' => 21,
                'body' => <<<'MD'
Most car scams follow a handful of patterns. Learn them and you'll spot trouble in minutes.

1. **The price is far too low.** A 2020 Camry for ₦6M is not a deal. Check the price guide.
2. **"The car is at the port; pay for clearing first."** Never pay for a car you haven't seen.
3. **The seller won't meet in daylight or at a public place.** Walk away.
4. **Pressure to pay now** because "another buyer is coming". Use a refundable deposit, not a rushed transfer.
5. **Papers don't match the car.** Compare the VIN on the papers, dashboard and door pillar.
6. **Paying into a personal account that isn't the seller's name.** Pay through AutoSwap (Paystack) so there's a receipt.
7. **Moving the chat off the platform immediately.** Keep conversations in AutoSwap messages so there's a record.

If something feels off, it probably is. Report suspicious listings to our support team.
MD,
            ],
            [
                'title' => 'Car financing in Nigeria: loans, lease and hire purchase',
                'excerpt' => 'From bank auto loans to dealer finance and hire purchase, here is how to fund your next car without paying cash upfront.',
                'days' => 28,
                'body' => <<<'MD'
Buying a car outright is not the only way. Nigerian banks and finance companies offer several options.

## Bank auto loans

Most commercial banks (GTBank, Access, Zenith, UBA, First Bank, FCMB) have dedicated vehicle finance products.

- **Loan-to-value**: typically 70–80% of the car's value.
- **Tenor**: 12–60 months.
- **Interest rate**: 18–28% per annum (reducing balance).
- **Requirements**: proof of income, 6 months bank statements, employment letter, valid ID, proforma invoice from a dealer.

The bank pays the dealer directly; you repay monthly. The car is registered in your name but the bank holds a lien until the loan is cleared.

## Hire purchase

You hire the car from the finance company and it becomes yours after the final payment. The finance company owns it during the term.

- **Deposit**: 20–30%.
- **Tenor**: 24–48 months.
- **Rate**: often quoted as a flat rate (e.g. 20% flat ≈ 35% APR). Ask for the reducing-balance equivalent.
- **Advantage**: easier approval than a bank loan for self-employed buyers.

## Dealer finance

Some dealerships partner with finance houses to offer on-the-spot approval. Convenient but compare the total cost of credit — it can be higher than going direct to a bank.

## Lease (operating lease)

You rent the car for a fixed period (usually 3–5 years) with an option to buy at the end. Monthly payments cover depreciation and finance charges. Maintenance is sometimes included. At the end you return the car or pay the residual value.

## Tips before you sign

1. **Compare APR**, not the monthly payment.
2. **Check for early settlement penalties**.
3. **Insist on comprehensive insurance** — the financier will require it anyway.
4. **Verify the dealer is on the bank's approved list** to avoid "ghost dealer" fraud.
5. **Factor in tracking device fees** (₦15–30k/year) that some lenders mandate.

Use AutoSwap's **price guide** to confirm the car's market value before you commit to a loan amount.
MD,
            ],
            [
                'title' => 'Transfer of ownership in Nigeria: step-by-step paperwork',
                'excerpt' => 'From change of ownership form to vehicle licence and insurance, here is the complete process to legally transfer a car into your name.',
                'days' => 35,
                'body' => <<<'MD'
Changing ownership is a legal requirement. Driving a car still registered to the previous owner exposes you to fines and liability.

## Documents you need

1. **Proof of ownership** (original) — the green booklet or the new PVC card.
2. **Vehicle licence** — current or expired.
3. **Roadworthiness certificate** — from an authorised VIO centre.
4. **Valid insurance** — at least third party.
5. **Customs duty papers** — for Tokunbo cars (original + photocopy).
6. **Sales agreement / change of ownership letter** — signed by both parties.
7. **Passport photographs** — 2 each for buyer and seller.
8. **Valid ID** — National ID, driver's licence, international passport or voter's card.
9. **Proof of address** — utility bill or bank statement (not older than 3 months).

## Step-by-step

### 1. Verify the seller owns the car
Match the name on the proof of ownership to the seller's ID. Check the VIN on the document, dashboard and door pillar.

### 2. Sign a change of ownership letter
Both parties sign a letter stating the sale price, date, VIN, engine number and that the seller has no claim after handover. Keep two copies.

### 3. Obtain a roadworthiness certificate
Take the car to a VIO centre. Cost: ₦5,000–₦10,000 depending on the state. Valid for 6 months.

### 4. Buy insurance
At least third party (₦5,000–₦15,000/year). Comprehensive is recommended. The policy must be in your name.

### 5. Go to the licensing office (MVAA)
Submit the documents at the Motor Vehicle Administration Agency (or equivalent in your state). Pay the fees:
- Change of ownership: ~₦10,000–₦15,000
- New vehicle licence: based on engine size (₦6,000–₦20,000)
- Number plate (if new): ~₦30,000–₦50,000
- SMS/processing fees: ~₦2,000

### 6. Collect your new documents
You receive a new proof of ownership in your name, a new vehicle licence and number plates (if applied for). The old plates are surrendered.

## Pro tips

- **Do it within 14 days** of purchase to avoid penalties.
- **Keep photocopies** of everything you submit.
- **Use AutoSwap's deposit** to hold the car while you process paperwork — the seller sees the commitment, you get time.
- **For company-owned cars**: you need a board resolution, CAC documents and a letter of authorisation.

## What if the seller is unavailable?

If the seller cannot appear (e.g., relocated), you need a sworn affidavit from them, a police report and a court order in some states. It is slower — budget 4–8 weeks.
MD,
            ],
            [
                'title' => 'Import duty and customs guide: how to verify papers and calculate costs',
                'excerpt' => 'Customs duty papers are the most forged document in Nigerian car sales. Learn to spot fakes and calculate the true landed cost.',
                'days' => 42,
                'body' => <<<'MD'
A Tokunbo car's value is only as good as its customs papers. Here is how to protect yourself.

## What genuine papers look like

1. **Single Goods Declaration (SGD)** — the main customs entry document. Has a unique C-number (e.g. C1234567).
2. **PAAR (Pre-Arrival Assessment Report)** — issued before the ship arrives, shows the assessed value and duty.
3. **Exit Note** — proves the car left the port legally.
4. **Terminal Delivery Order (TDO)** — from the terminal operator releasing the car.

All documents carry the **same VIN, make, model, year and engine number**. Mismatches = red flag.

## How to verify on the Nigeria Customs Service portal

1. Go to `https://portal.customs.gov.ng` (or the current NCS verification URL).
2. Enter the **C-number** from the SGD.
3. The portal returns the vehicle details, assessed value, duty paid and status (cleared/queried).
4. Cross-check every field against the car and the papers in hand.

If the portal returns "No record found" or different details, the papers are fake.

## Calculating landed cost (rough guide)

| Item | Typical rate |
|------|--------------|
| Import duty | 20% of CIF value |
| Levy | 10–15% of CIF value (ECOWAS, CISS, etc.) |
| VAT | 7.5% of (CIF + duty + levies) |
| Terminal charges | ₦150k–₦300k (port handling, storage) |
| Clearing agent fee | ₦80k–₦200k |
| Transport to your city | ₦50k–₦200k |

**CIF value** = cost of car abroad + insurance + freight to Nigerian port.

Example: a $10,000 car (₦15M at ₦1,500/$)
- Duty (20%): ₦3M
- Levies (~12%): ₦1.8M
- VAT (7.5% on ₦19.8M): ₦1.49M
- Terminal + agent + transport: ~₦0.6M
- **Total landed ≈ ₦22M**

## Red flags

- **"Duty paid" but no SGD/PAAR** — impossible.
- **Photocopies only** — insist on originals.
- **VIN on papers ≠ VIN on car** — walk away.
- **Seller pressures you to skip verification** — they know it's fake.
- **Customs "officer" offers to "fix" papers** — that is forgery.

## AutoSwap tip

Use the **price guide** on a verified Tokunbo listing. If the asking price is far below the estimated landed cost for that year/model, the papers are likely problematic.
MD,
            ],
            [
                'title' => 'Electric and hybrid cars in Nigeria: charging, maintenance and models available',
                'excerpt' => 'EVs and hybrids are arriving in numbers. Here is what you need to know about charging at home, public infrastructure, battery life and the models you can actually buy today.',
                'days' => 49,
                'body' => <<<'MD'
Electric vehicles (EVs) and hybrids are no longer unicorns in Lagos and Abuja. But the ownership experience is different.

## What is available (2024–2025)

| Type | Models seen in Nigeria | Notes |
|------|------------------------|-------|
| **Full EV** | Hyundai Kona EV, Kia EV6, MG4, BYD Atto 3, Tesla Model 3/Y (grey import) | 300–500 km WLTP range |
| **Plug-in hybrid (PHEV)** | Mitsubishi Outlander PHEV, Range Rover P400e, BMW X5 xDrive45e | 40–80 km electric range, then petrol |
| **Self-charging hybrid (HEV)** | Toyota Camry Hybrid, Corolla Cross Hybrid, RAV4 Hybrid, Lexus ES 300h, UX 250h | No plug needed, ~30% fuel saving |

## Charging at home

- **Level 1 (3-pin socket)**: 2.3 kW → 15–25 hours for a 60 kWh battery. Works on any 13 A socket but slow.
- **Level 2 (wallbox)**: 7.4 kW (single phase) or 11–22 kW (three phase) → 4–8 hours. Requires dedicated circuit and an electrician.
- **Cost**: ₦200k–₦600k for a decent 7.4 kW wallbox (e.g., EVBox, Wallbox, Schneider).
- **Tip**: Install a **separate meter** if your estate allows it — you pay residential tariff instead of commercial.

## Public charging

- **Lagos**: 10+ stations (Sahara Power, EVCharge.ng, possible NNPC/NNPC Retail rollout). Mostly 50 kW DC fast chargers.
- **Abuja**: 5+ stations (mostly at malls and hotels).
- **Apps**: EVCharge.ng, PlugShare (shows community-reported points).
- **Cost**: ₦150–₦300/kWh at DC chargers vs ₦60–₦80/kWh at home (band A).

## Maintenance reality

| Item | EV | Hybrid |
|------|-----|--------|
| Engine oil / filter | ❌ | ✅ (less frequent) |
| Brake pads | Last 2× longer (regen) | Last longer |
| Coolant | Battery coolant (every 4–5 yr) | Engine + battery coolant |
| Transmission | Single-speed reduction gear | e-CVT / DCT |
| Battery warranty | 8 yr / 160k km (typical) | 8 yr / 160k km |
| 12 V aux battery | ✅ (replaces every 3–4 yr) | ✅ |

## Buying used EV/hybrid checklist

1. **Battery health report** — ask for a dealer scan (SoH %). Below 80% = negotiate hard.
2. **Charging cable included** — Type 2 (Mennekes) for AC, CCS2/CHAdeMO for DC.
3. **Service history** — hybrids need inverter coolant changes; EVs need brake fluid.
4. **Tyres** — EVs eat tyres faster (instant torque, heavy battery).
5. **Warranty transferability** — some brands (Tesla) do not transfer; others (Hyundai, Kia, Toyota) do.

## Is it worth it?

- **Daily Lagos commute (< 60 km/day)**: Home-charged EV saves ₦150k–₦300k/year on fuel.
- **Interstate travel**: PHEV or HEV is safer until the highway charging corridor exists.
- **Resale**: Still uncertain. Tokunbo hybrids (Camry, RAV4) hold value well; full EVs depreciate faster.

AutoSwap's **swap value checker** now includes hybrid/EV comparables — use it before you list or offer.
MD,
            ],
            [
                'title' => 'Selling your car safely on AutoSwap: avoid scams, meet buyers, get paid',
                'excerpt' => 'From listing photos to the final handover, here is the safe way to sell your car on AutoSwap — verified buyers, protected payments, zero wahala.',
                'days' => 56,
                'body' => <<<'MD'
Selling a car privately in Nigeria carries risk. AutoSwap's tools are designed to remove the guesswork.

## 1. List it right

- **Photos**: 8–10 clear shots (front, back, sides, interior, dashboard, engine bay, boot, VIN plate). Daylight, clean car.
- **Details**: Honest mileage, service history, known faults. Hiding issues wastes everyone's time and triggers returns.
- **Price**: Use the **price guide** on the listing page. Overpricing = no views; underpricing = scammers.
- **Swap toggle**: If you're open to swapping, turn it on — you'll get swap offers too.

## 2. Screen buyers in-app

- **Verified badge**: Prioritise buyers with the verified badge (ID + phone + address verified).
- **Message first**: Keep all conversation in AutoSwap chat. There is a record if anything goes wrong.
- **Red flags**: "Send me your WhatsApp immediately", "My agent will inspect", "I'm abroad, pay for shipping".

## 3. The viewing

- **Daylight only**, public place (mall car park, filling station, your mechanic's shop).
- **Bring a friend** or your mechanic.
- **Test drive**: You drive first, then them. Check their licence. Photograph it.
- **No solo trips** to "their mechanic" — you go together or they come to yours.

## 4. Offers and deposits

- **Purchase offer**: Buyer proposes a price. You accept, reject or counter.
- **Swap offer**: They offer their car + cash top-up. Check their car's listing and price guide.
- **Deposit**: Once you accept, the buyer pays a **10% deposit (configurable)** via Paystack. The car is marked **Reserved** — no one else can buy it.
- **Deposit is refundable** if you misrepresented the car. Otherwise it applies to the purchase.

## 5. Payment and handover

- **Full payment via Paystack** (bank transfer, card, USSD). You get instant confirmation; funds settle to your bank account (T+1).
- **Never accept cash** in a car park. Never accept "transfer screenshot" without Paystack confirmation.
- **Handover checklist**:
  1. Proof of ownership (signed on the back by you)
  2. Vehicle licence (current)
  3. Roadworthiness certificate
  4. Insurance certificate (buyer arranges theirs)
  5. Change of ownership letter (two copies, both signed)
  6. Two passport photos each
  7. All keys, spare tyre, jack, tools
  8. Signed receipt stating "sold as seen, no warranty"

## 6. After the sale

- **Remove your plates** (unless the buyer is transferring in your state and you agree to leave them).
- **Notify your insurance** to cancel or transfer.
- **Keep copies** of everything for 12 months.

## AutoSwap protection

- **Verified sellers only** — buyers see your badge.
- **Paystack escrow** — deposit holds the car, full payment releases it.
- **Message record** — every chat is timestamped.
- **Dispute support** — if something goes wrong, we have the audit trail.

List your car today — it takes 10 minutes and the first view is free.
MD,
            ],
            [
                'title' => 'Car maintenance costs by brand: what to budget for Toyota, Honda, Lexus, Mercedes and more',
                'excerpt' => 'Parts prices, common faults and service intervals for the most popular brands in Nigeria. Plan your ownership budget before you buy.',
                'days' => 63,
                'body' => <<<'MD'
The purchase price is only the beginning. Here is what Nigerian owners typically spend on maintenance and repairs by brand (2024 prices, indie mechanics in Lagos/Abuja).

## Quick comparison (annual budget for a 5–8 year old car, 20k km/year)

| Brand | Routine service | Common repairs | Parts availability | Typical annual spend |
|-------|-----------------|----------------|-------------------|----------------------|
| **Toyota** | ₦40k–₦80k | Suspension bushings, AC compressor, throttle body | Excellent (OEM & aftermarket) | ₦150k–₦300k |
| **Honda** | ₦40k–₦80k | VTC actuator, CV joints, AC, power steering pump | Excellent | ₦180k–₦350k |
| **Lexus** | ₦60k–₦120k | Same as Toyota + air suspension (RX), dash cracks | Excellent (shared with Toyota) | ₦200k–₦400k |
| **Nissan** | ₦35k–₦70k | CVT transmission (avoid 2013+ Jatco), radiator, AC | Good | ₦150k–₦350k |
| **Hyundai/Kia** | ₦35k–₦70k | Theta II engine (recall check), dual-clutch DCT, AC | Good | ₦150k–₦300k |
| **Mazda** | ₦40k–₦80k | SkyActiv carbon buildup, suspension, infotainment | Fair (some parts Toyota-shared) | ₦200k–₦400k |
| **Mercedes-Benz** | ₦80k–₦180k | Airmatic suspension, ABC pumps, turbo actuators, electronics | Fair (specialist needed) | ₦400k–₦800k+ |
| **BMW** | ₦80k–₦180k | Oil leaks (valve cover, OFHG), cooling system, VANOS, iDrive | Fair | ₦400k–₦800k+ |
| **Audi** | ₦80k–₦180k | DSG mechatronics, TFSI carbon, timing chain (early EA888), suspension | Fair | ₦400k–₦800k+ |
| **Land Rover** | ₦100k–₦200k | Air suspension, coolant pipes, transfer box, electronics | Poor (long lead times) | ₦600k–₦1.5M+ |
| **Ford** | ₦40k–₦80k | EcoBoost carbon, PowerShift DCT (avoid), cooling | Good | ₦200k–₦400k |
| **Volkswagen** | ₦50k–₦100k | DSG mechatronics, TSI carbon, water pump, coil packs | Good | ₦250k–₦500k |

## Common "Nigerian used" specific issues

- **Suspension**: Potholes kill shocks, bushings, ball joints, control arms — budget ₦80k–₦200k per axle every 2–3 years.
- **AC**: Compressor, condenser, evaporator leaks — ₦60k–₦150k.
- **Underbody**: Exhaust flex pipes, catalytic converter theft (protect with a cage).
- **Electrical**: Rodent wiring damage (tape harnesses, use deterrent).

## Service intervals (severe schedule — Nigerian conditions)

| Item | Interval |
|------|----------|
| Engine oil + filter | 5,000 km / 6 months |
| Gearbox oil (AT/CVT/DSG) | 40,000 km |
| Brake fluid | 2 years |
| Coolant | 40,000 km / 2 years |
| Spark plugs | 40,000 km (iridium 80k) |
| Air / cabin filter | 15,000 km |
| Brake pads | Inspect every service |

## How to reduce costs

1. **Find a trusted indie specialist** for your brand — dealer labour is 2–3×.
2. **Buy OEM parts online** (Mikano, Carmudi, Jumia, Konga) and supply to your mechanic — saves 20–40%.
3. **Join owner WhatsApp groups** — group buys, mechanic recommendations, DIY guides.
4. **Pre-purchase inspection** — ₦15k–₦30k now saves ₦500k later.
5. **Use AutoSwap's price guide** — factor maintenance into your offer price.

## Brand-specific watchouts

- **Toyota V6 (2GR-FE)**: Water pump at 100k km (₦80k labour). Timing chain is lifetime but guides wear.
- **Honda V6 (J35)**: VTC actuator rattle on cold start — ₦120k–₦180k.
- **Lexus RX 350**: Rear air bags leak — ₦150k/pair. Convert to coils (₦80k) if budget tight.
- **Mercedes W204/W212**: Front lower control arm bushes — ₦60k/side every 60k km.
- **BMW F30/F10**: Oil filter housing gasket (₦40k), valve cover gasket (₦60k), coolant expansion tank (₦30k).
- **VW/Audi 2.0 TSI**: Carbon clean every 60k km (₦50k–₦80k). Water pump + thermostat housing (₦70k).

## Bottom line

A ₦8M Toyota costs ~₦200k/year to run. A ₦8M Mercedes costs ~₦600k/year. **Buy the car whose maintenance budget you can afford, not just the purchase price.**

List your car on AutoSwap with honest service records — buyers pay a premium for documented history.
MD,
            ],
        ];

        foreach ($posts as $p) {
            Post::updateOrCreate(
                ['slug' => Str::slug($p['title'])],
                [
                    'title' => $p['title'],
                    'excerpt' => $p['excerpt'],
                    'body' => $p['body'],
                    'published_at' => now()->subDays($p['days']),
                ]
            );
        }
    }
}
