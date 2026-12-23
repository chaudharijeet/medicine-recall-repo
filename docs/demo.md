# Run a Dosemark demo

Use the [private PHP installation](../README.md#local-setup) for these steps. Start with a fresh guest in a private browsing window. The sample purchases are dated relative to the day you start, so use the batch numbers to identify them. Switch roles with **Demo mode** in the top bar. Each role switch returns you to the same fictional scenario.

## Start with a question

> You bought this medicine twice. Both packets have the same name and strength. One batch has just been recalled. Which packet do you bring to your pharmacist?

Use [the two-page paper kit](../public/assets/classroom-kit.pdf) or draw the same marks on empty paper envelopes. Avoid using real medicines in a classroom demonstration.

| Paper packet | What the guest bought | Mark | What to show |
| --- | --- | --- | --- |
| A | Novacil 500 mg · `NV-2841` · 6 capsules | Triangle with a dot | The initial notice covers this batch. |
| B | Novacil 500 mg · `NV-3012` · 3 capsules | Cross | Same name and maker, different batch. |
| C | Velora 10 mg · `VL-9253` · 10 tablets | Open circle | A finished purchase can still receive a notice. |
| D | Cofnera 100 ml · 1 bottle | Two lines | The system lacks the batch until you supply it. |

**Show A and B.** Select **Review alert**. Compare the printed batches one at a time. Open **Purchases → Find by mark** and choose the cross. That purchase stays separate even though the name, strength and manufacturer match A. If the buyer never drew a mark and the cut strip lost its batch, the software cannot reconstruct the missing evidence.

## Demonstrate a late recall

1. In **Notice editor**, choose **Velora 10 mg**. Keep the generated reference and enter `VL-9253`. A suitable fictional reason is “A later packaging check found a strength label error.”
2. Select **Submit for review**. The draft has no effect on the customer.
3. Switch to **Reviewer**, check the product and batch, confirm, then select **Publish demo recall**.
4. Switch to **Customer**. Open **Alerts** and choose the Velora entry. The affected purchase was finished. The dashboard still prioritises the current Novacil recall. In **Past**, Velora shows the mark for the finished packet. Open the other Velora purchase, `VL-9308`, to see the difference.

A notice cannot undo a dose someone has already taken. It can still identify the recorded batch, purchase date and pharmacy so that the person can ask about follow-up. Symptoms alone cannot identify a batch or establish the cause of an illness. Dosemark cannot assess exposure, diagnose illness or decide treatment.

**Optional live demonstration.** Save a fictional practice account using the avatar → **Account & preferences**. Sign into the same account in a different browser profile or a private window. Leave the customer dashboard visible in one profile while you publish a notice in the other. Expect a banner within about 15 seconds, or when the customer tab becomes visible again. Two tabs sharing a session will also share the selected role.

## Show uncertainty and corrections

Repeat the notice process with **Cofnera 100 ml** and `CF-103`. The result is **Possible match**. The system has the right product and lacks the customer's batch.

- Open the purchase and enter the printed `CF-103` from D. A new **Recall match** replaces the earlier possible match.
- To demonstrate a mismatch in a fresh scenario, enter a different fictional code such as `CF-104`. The inbox records **Different batch** for that notice.

After saving `CF-103`, open the packet and select **Correct a saved batch**. Enter `CF-104`, give a fictional reason and confirm. Show the **Batch corrections** record and the new inbox update. Open the earlier message to see the original batch and a link to the update. Restoring `CF-103` generates another exact match.

Now return as **Reviewer** and withdraw the active notice. Affected purchases receive an update. The earlier warning stays in history as replaced.

To demonstrate spacing, add **Velora 10mg** with maker **Juniper Pharma** and form **Tablets**. Choose a fresh fictional batch. The app suggests the existing medicine. After saving, **Velora 10 mg** has a new purchase with its own mark. A different strength or form remains a separate medicine.

## Try both pharmacy paths

**Automatic registration**

1. In the Customer role, open the avatar → **Account & preferences**. Scroll to **Connected pharmacies**.
2. Grant consent to **Cedar Pharmacy** and copy the `DM-` customer code.
3. Switch to **Cedar Pharmacy**. Select **Novacil 500 mg** and try `NV-2841`. A published notice blocks the sale.
4. Try a new fictional batch `NV-4000`, quantity 3. Paste the customer code and issue the receipt. The checkout shows the mark for the outer envelope.
5. Return to Customer. Select **View confirmation** and expand **SMS**. The wording works as plain text. Channel choices for future messages live in the account settings.
6. Disconnect Cedar Pharmacy. The code stops working, and previous purchases stay available for matching.

**One-time receipt**

Leave the customer code empty at checkout. Copy the 12-character receipt code, switch to Customer, then choose **Purchases → Link receipt**. Review the sale, choose a mark and give consent. Retrying the same code leaves one purchase.

**Non-participating shop**

Choose **Add medicine** manually or **Scan packet**. Use a close crop of one fictional printed label with a batch field such as `B.No.`, `LOT` or `Batch`. Select **Try sample** for a built-in image. Correct the suggested details before saving. Use **I can’t find the batch number** if the strip and invoice lack a readable code. A typical retail barcode may identify only the product. The photo reader does not decode barcodes or QR codes.

## Answer a security question

The server checks the current workspace, permitted action, request token and data before writing to MySQL. A transaction completes the checkout and the matching update together. Different guests cannot read each other's purchase records by changing the link. All roles are intentionally available to the same demo visitor. A real pharmacy or regulator would need independently authenticated staff and verified source data.
