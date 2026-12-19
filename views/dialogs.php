<dialog id="add" aria-labelledby="add-title">
    <div class="modal-heading"><h2 id="add-title">Add medicine</h2><button data-close aria-label="Close"><?=icon('x')?></button></div>
    <p>Register one packet or cut strip. Use fictional data only.</p>
    <div class="inline-actions"><button class="btn small" data-scan><?=icon('scan-text',16)?>Scan photo</button><button class="btn small" data-open="receipt"><?=icon('receipt-text',16)?>Use receipt code</button></div>
    <form method="post" class="stack" id="packet-form">
        <?=fields('add',['key'=>bin2hex(random_bytes(16))])?>
        <div class="callout info compact" id="ocr-result" role="status" hidden></div>
        <input type="hidden" name="scanned" value="1" disabled>
        <label>Medicine
            <select name="product" required>
                <option value="">Select a medicine</option>
                <option value="new">+ Create a new medicine</option>
                <?php productOptions($catalog); ?>
            </select>
        </label>
        <fieldset class="stack" id="custom" hidden disabled>
            <label>Name and strength<input type="text" name="name" maxlength="58" placeholder="e.g. Velora 10 mg" required></label>
            <div class="pair">
                <label>Manufacturer<input type="text" name="maker" maxlength="48" placeholder="Fictional lab" required></label>
                <label>Form<select name="form"><?php foreach (FORMS as $form=>$art): ?><option><?=h($form)?></option><?php endforeach ?></select></label>
            </div>
        </fieldset>
        <div class="pair">
            <label>Batch number<input type="text" name="batch" autocomplete="off" maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9.\/_\-]{0,31}" required placeholder="e.g. NV-2841"></label>
            <label>Quantity<input type="number" name="qty" min="1" max="999" required value="1"></label>
        </div>
        <label class="tick"><input type="checkbox" name="unknown">I can’t find the batch number</label>
        <small id="unknown-hint" hidden>Only possible matches can be shown for batch-specific recalls until you add the batch.</small>
        <div class="pair">
            <label>Purchased on<input type="date" min="1900-01-01" max="<?=today()?>" value="<?=today()?>" required name="bought"></label>
            <label>Expiry <span class="subtle">(optional)</span><input name="expiry" type="month" placeholder="YYYY-MM"></label>
        </div>
        <label>Pharmacy <span class="subtle">(optional)</span><input type="text" name="pharmacy" maxlength="60" placeholder="e.g. Cedar Pharmacy"></label>
        <?php markChooser($marks); ?>
        <label class="tick" id="ocr-confirm" hidden><input type="checkbox" name="verified" required disabled>I checked the medicine, strength, form, manufacturer and batch entry against the label.</label>
        <button class="btn primary full">Save packet <?=icon('arrow-right')?></button>
    </form>
</dialog>
<dialog id="receipt" aria-labelledby="receipt-title">
    <div class="modal-heading"><h2 id="receipt-title">Link a pharmacy purchase</h2><button data-close aria-label="Close"><?=icon('x')?></button></div>
    <p>In Demo mode, record a sale as a pharmacy first. Return as Customer to enter the receipt code here.</p>
    <form method="post" class="stack">
        <?=fields('lookup',['back'=>'page=purchases'])?>
        <label>Receipt code<input type="text" name="code" pattern="[0-9a-fA-F]{12}" minlength="12" maxlength="12" autocomplete="off" required placeholder="12 characters"></label>
        <button class="btn primary">Review purchase</button>
    </form>
    <a class="link separated" href="/?page=account#pharmacies">Connect a pharmacy for future purchases <?=icon('arrow-right',16)?></a>
</dialog>
<dialog id="scan" aria-labelledby="scan-title">
    <div class="modal-heading"><h2 id="scan-title">Scan a packet</h2><button data-close aria-label="Close"><?=icon('x')?></button></div>
    <p>Use a clear photo of the printed batch or one invoice line. Text recognition runs here in your browser. Photos stay on your device.</p>
    <div class="scan-box">
        <img src="/assets/images/scan-demo.png" alt="Sample Novacil 500 mg pack showing batch NV-2841" id="scan-preview">
        <div class="scan-controls"><label class="btn primary"><?=icon('camera')?>Choose photo<input type="file" accept="image/png,image/jpeg,image/webp" id="photo" class="sr"></label>
        <button class="btn" id="try-scan">Try sample</button></div>
    </div>
    <p id="scan-status" role="status">Use a sample or a fictional test image. Check every letter and digit before saving.</p>
    <button class="link" data-add>Enter details manually <?=icon('arrow-right',16)?></button>
</dialog>
<dialog id="finder" aria-labelledby="finder-title">
    <div class="modal-heading"><h2 id="finder-title">Find a packet by mark</h2><button data-close aria-label="Close"><?=icon('x')?></button></div>
    <p>Pick the symbol you drew on the envelope. Verify the printed details in the purchase record before relying on a match.</p>
    <div class="finder-grid">
        <?php foreach ($packets as $p): ?>
            <a href="/?page=packet&amp;id=<?=$p['id']?>" aria-label="<?=h(markName($p['mark']))?>" title="<?=h(markName($p['mark']))?>">
                <?=mark($p['mark'])?><small><?=h(markName($p['mark']))?></small>
            </a>
        <?php endforeach ?>
    </div>
    <p>If a packet has no mark, search Purchases using its printed batch or pharmacy.</p>
    <a class="btn full" href="/?page=purchases">Browse purchase history</a>
</dialog>
<dialog id="login" aria-labelledby="login-title">
    <div class="modal-heading"><h2 id="login-title">Sign in to Dosemark</h2><button data-close aria-label="Close"><?=icon('x')?></button></div>
    <p>Open a saved practice account. Unsaved guest edits stay in the current guest session and won’t transfer.</p>
    <form method="post" class="stack">
        <?=fields('login',['back'=>'page=account'])?>
        <label>Username<input type="text" name="username" autocomplete="username" minlength="3" maxlength="30" required></label>
        <label>Practice password<input type="password" name="password" autocomplete="current-password" minlength="12" maxlength="72" required></label>
        <button class="btn primary">Sign in</button>
    </form>
</dialog>
