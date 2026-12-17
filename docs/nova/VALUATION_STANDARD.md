# NOVA valuation method requirements

## Applicable framework

For an internal market-value estimate of an ordinary property listing, the design follows the current Vietnam Valuation Standards on the market approach (Circular 32/2024/TT-BTC) and real-estate valuation (Circular 42/2024/TT-BTC). This is an internal decision-support workflow, not a valuation certificate or state land-price determination. Circular 42/2024/TT-BTC expressly excludes land valuation under land-law procedures; those cases must use the applicable land-price rules instead.

## Comparison method acceptance rules

- Use the comparison method only when at least three comparable properties have public market transfer, asking-to-buy, or asking-to-sell information near the valuation date and location. Each comparable must come from a different person or organization.
- Capture the valuation date, information source, observed date, transaction/listing condition, legal status, and physical/economic characteristics. The valuer must assess whether each data point is reliable and sufficiently similar.
- Analyze and adjust the comparable prices. Apply legal-status and transaction-condition adjustments before economic/technical-property adjustments. Within each group, apply absolute adjustments before percentage adjustments. Store each factor, its direction/amount or percentage, and its market evidence/rationale.
- Produce an indicated value for each comparable. Do not average raw unit prices or use a median as a substitute for adjustment analysis.
- Apply the standard's control that each indicated price differs from the mean of indicated prices by no more than 15%. If it fails, do not generate a point estimate; require review of comparables/adjustments.
- Select the conclusion by reviewing information quality, smallest gross adjustments, fewer adjustments, smaller individual adjustment magnitudes, and smallest net adjustments. Keep the valuation professional's conclusion and reasoning with the evidence.

## Current implementation boundary

The previous two-transaction median calculator was removed. NOVA now captures the declared independent source party for verified-transaction references. The comparison worksheet requires at least three distinct source parties, a valuation date, a per-sample comparability rationale, numeric adjustments and rationale for legal/transaction and economic/technical factors, a 100% weighting with a conclusion rationale, and the 15% dispersion control. The service calculates each indicated unit price in the prescribed group/order sequence and stores the complete inputs, calculations, and evidence snapshot as a distinct `comparison_estimate` record. This is a standards-guided calculation supported by a human assessor, not AI output or an official appraisal certificate. The assessor remains responsible for source validity and reasoned weighting. Existing references may still be viewed and attached to a human expert proposal. Synthetic local records must not be represented as market evidence.

## Authoritative references

- Circular 32/2024/TT-BTC: https://vanban.chinhphu.vn/?classid=1&docid=210428&orggroupid=4&pageid=27160
- Circular 42/2024/TT-BTC: https://vanban.chinhphu.vn/?docid=210506&pageid=27160
- Decree 71/2024/NĐ-CP on land prices: https://vanban.chinhphu.vn/?docid=210523&pageid=27160
