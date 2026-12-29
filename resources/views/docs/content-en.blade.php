{{--
    User documentation – English. Prose in <section id="…"><h2> blocks; the
    table of contents and the search are built from these in docs/show.blade.php.
    Deliberately kept simple. Highlight boxes (.doc-box) only where something
    really matters.
--}}

<section id="welcome">
    <h2>Welcome</h2>
    <p>
        This program helps you keep track of your equipment and your digital access –
        from laptops and printers to software licences. At a glance you can see what
        you own, where it is and how long the warranty still runs.
    </p>
    <p>
        You can read this guide from top to bottom, or simply use the
        <strong>table of contents</strong> on the left, or search for a keyword in the
        box at the top.
    </p>
    <div class="doc-box doc-box-info">
        <span class="doc-box-label">{{ __('docs.box_info') }}</span>
        <p>
            What you see in the menu and are allowed to do depends on your role. Some
            areas (for example Users or Clients) are only visible to administrators. If
            a menu item is missing, it is not enabled for your role.
        </p>
    </div>
</section>

<section id="signin">
    <h2>Signing in and out</h2>
    <p>
        Sign in with your email address and password. When you are done, sign out again
        via <strong>Sign out</strong> at the bottom left – this matters especially on
        devices shared with others.
    </p>
    <p>
        Your name, your role and your client are always shown at the bottom left of the
        sidebar.
    </p>
</section>

<section id="language">
    <h2>Changing the language</h2>
    <p>
        The program speaks English and German. By default it follows your browser's
        language. If you prefer a fixed language, set it under
        <strong>Settings&nbsp;→ Display</strong>. This personal choice then applies
        everywhere, no matter which device you sign in from.
    </p>
</section>

<section id="overview">
    <h2>The overview (home page)</h2>
    <p>
        After signing in you land on the <strong>Overview</strong>. It sums up the key
        figures: how many devices are recorded, how they split across the different
        statuses, and which devices have a warranty ending soon. The tiles take you
        straight into the matching area.
    </p>
</section>

<section id="devices">
    <h2>Managing devices</h2>
    <p>
        Under <strong>Devices</strong> you find your entire inventory. Each device has,
        among other things, a name, a manufacturer, a model, a category, a location and
        a status (for example “in use” or “retired”).
    </p>
    <p>
        You add a new device with the <strong>Create</strong> button. To change one,
        click a row in the list. The search box and the filters above the list help you
        find individual devices quickly.
    </p>
    <div class="doc-box doc-box-tip">
        <span class="doc-box-label">{{ __('docs.box_tip') }}</span>
        <p>
            Every device automatically gets a unique inventory number. This number also
            appears on the label you can stick on – so each device can be identified
            again later without any doubt.
        </p>
    </div>
</section>

<section id="labels">
    <h2>Printing labels</h2>
    <p>
        Under <strong>Print labels</strong> you create stickers with the inventory
        number and a code you can scan. You can select several devices and print their
        labels together.
    </p>
    <p>
        If the printout does not sit neatly on your labels, check the format and the
        resolution (dpi) of your label printer under
        <strong>Settings&nbsp;→ Label printing</strong>.
    </p>
</section>

<section id="virtual-assets">
    <h2>Virtual assets and product keys</h2>
    <p>
        Not everything is physical: you manage software, licences and cloud access
        under <strong>Virtual assets</strong>. You can link them to the devices they
        belong to, so it is clear where a licence is being used. Anyone who may
        manage devices can create and change them. Only administrators can delete them.
    </p>
    <p>
        For a virtual asset you can store a <strong>product key</strong> (licence key).
        It is encrypted in your browser before it is saved. Only the person who entered
        it can read it – nobody else, not even an administrator, can view it.
    </p>
    <p>
        To view it, click <strong>Show</strong> next to the product key and enter your
        password. The key then becomes visible only to you, and only for a moment.
    </p>
    <div class="doc-box doc-box-warn">
        <span class="doc-box-label">{{ __('docs.box_warning') }}</span>
        <p>
            Your product keys are protected with your password. If your password is
            reset (for example because you forgot it), the stored product keys
            <strong>can no longer be decrypted</strong> and are lost. So keep important
            licence keys in a safe place as well.
        </p>
    </div>
    <p>
        If you change your password <em>yourself</em> (knowing the old one), the keys
        are kept – they are automatically re-secured with the new password in your
        browser. Wait until saving has finished and do not leave the page early.
        You will be signed out on all your other devices.
    </p>
</section>

<section id="aging-devices">
    <h2>Aging devices and warranty</h2>
    <p>
        The <strong>Aging devices</strong> page shows what you should take care of soon:
        devices whose warranty is ending in the next few weeks or has already expired,
        as well as retired devices. This way you spot in good time where a replacement
        or an extension is due.
    </p>
    <p>
        You do not enter the <strong>warranty end</strong> yourself. It is calculated
        automatically from the purchase date and the chosen warranty type. In the
        device details you see a badge at the top showing whether the warranty is valid,
        ending soon or expired.
    </p>
    <div class="doc-box doc-box-info">
        <span class="doc-box-label">{{ __('docs.box_info') }}</span>
        <p>
            If a device has no warranty end, there is usually no purchase date, or no
            warranty type with a stored duration. Add both and the value is calculated
            automatically.
        </p>
    </div>
</section>

<section id="master-data">
    <h2>Master data: categories, locations, warranty types, templates</h2>
    <p>
        Master data are the recurring building blocks you assemble your devices from.
        You maintain them in one place and simply pick them on the device:
    </p>
    <ul>
        <li><strong>Categories</strong> – the kind of device (e.g. laptop, monitor, printer).</li>
        <li><strong>Locations</strong> – where a device sits (e.g. room, building, address).</li>
        <li><strong>Warranty types</strong> – their duration determines when the warranty ends.</li>
        <li><strong>Templates</strong> – pre-fill common details when you create a device.</li>
    </ul>
    <div class="doc-box doc-box-tip">
        <span class="doc-box-label">{{ __('docs.box_tip') }}</span>
        <p>
            Some master data are <strong>global</strong> and are maintained centrally by
            the system administrator – they are available to everyone but can only be
            changed there. You can add your own entries for your client on top.
        </p>
    </div>
</section>

<section id="users">
    <h2>Users and roles</h2>
    <p>
        Administrators manage under <strong>Users</strong> who may sign in and what role
        each person has. The role decides which areas are visible and what someone is
        allowed to change.
    </p>
    <div class="doc-box doc-box-warn">
        <span class="doc-box-label">{{ __('docs.box_warning') }}</span>
        <p>
            If an administrator resets a user's password, that user's personally
            encrypted product keys are lost (see “Virtual assets and product keys”). So
            only reset a password when there is no way around it.
        </p>
    </div>
</section>

<section id="clients">
    <h2>Clients</h2>
    <p>
        A <strong>client</strong> is a separate organisation within the program – for
        example a site or a customer. Each client only sees its own devices and users.
        Creating and managing clients is reserved for system administrators. If a client
        is no longer active, its users cannot sign in.
    </p>
</section>

<section id="legal">
    <h2>Imprint and privacy</h2>
    <p>
        You can reach the <strong>Imprint</strong> and the <strong>Privacy policy</strong>
        at any time at the bottom of the sidebar. Administrators can edit the texts under
        <strong>Legal pages</strong> – separately for German and English.
    </p>
</section>

<section id="settings">
    <h2>Personal settings</h2>
    <p>
        Under <strong>Settings</strong> (bottom left) you adapt the program to yourself:
    </p>
    <ul>
        <li><strong>Label printing</strong> – default format and resolution of your printer.</li>
        <li><strong>Devices</strong> – which status is suggested for new devices.</li>
        <li><strong>Display</strong> – your preferred language.</li>
        <li><strong>Password</strong> – change your sign-in password.</li>
    </ul>
    <div class="doc-box doc-box-info">
        <span class="doc-box-label">{{ __('docs.box_info') }}</span>
        <p>
            Choose a new password you can remember well. A strong but forgotten password
            can only be reset – and that loses your encrypted product keys.
        </p>
    </div>
</section>

<section id="keyboard">
    <h2>Using the keyboard</h2>
    <p>Everything also works without a mouse:</p>
    <ul>
        <li><strong>Tab</strong> moves to the next element, with <strong>Shift</strong> back. The first press offers “Skip to content”.</li>
        <li><strong>Enter</strong> opens an entry or activates a button.</li>
        <li><strong>Arrow keys</strong> select in lists and suggestions, <strong>Escape</strong> closes them.</li>
        <li>After choosing a filter with the keyboard, confirm it with <strong>Filter</strong> or <strong>Search</strong>.</li>
    </ul>
</section>

<section id="help">
    <h2>Still have questions?</h2>
    <p>
        Use the search box at the top to jump straight to the right section – it also
        finds partial words. If you get stuck, contact the administrator of your client.
    </p>
</section>
