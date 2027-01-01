<?php

/**
 * Suggested privacy policy text for Settings › Privacy › Policy Guide.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Privacy;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Module\ProModuleInterface;
/**
 * Builds the "Amelia Stay" Policy Guide entry from core paragraphs and module contributions.
 *
 * Every sentence states only what the plugin does (AMST-427). Markup follows core's own suggested
 * text: one `wp-suggested-text` wrapper, `h2` section headings, owner guidance in
 * `privacy-policy-tutorial` elements, which the Policy Guide leaves out of the copied text.
 */
final class PrivacyPolicyGuide
{
    /**
     * @var list<array<string, list<PrivacyPolicyParagraph>>>
     */
    private array $contributions = array();
    public const SECTION_COLLECT = 'collect';
    public const SECTION_PURPOSES = 'purposes';
    public const SECTION_RETENTION = 'retention';
    public const SECTION_RECIPIENTS = 'recipients';
    public const SECTION_RIGHTS = 'rights';
    /**
     * Payment methods: shown under the recipients heading, after every other recipient.
     *
     * @var string
     */
    public const SECTION_PAYMENTS = 'payments';
    /**
     * Keys modules may contribute to.
     *
     * @var list<string>
     */
    public const SECTIONS = array(self::SECTION_COLLECT, self::SECTION_PURPOSES, self::SECTION_RETENTION, self::SECTION_RECIPIENTS, self::SECTION_PAYMENTS, self::SECTION_RIGHTS);
    /**
     * Headings in display order, each with the keys rendered under it in that order.
     *
     * Payment paragraphs come last under the recipients heading, so they stay together.
     *
     * @var array<string,list<string>>
     */
    private const HEADINGS = array(self::SECTION_COLLECT => array(self::SECTION_COLLECT), self::SECTION_PURPOSES => array(self::SECTION_PURPOSES), self::SECTION_RETENTION => array(self::SECTION_RETENTION), self::SECTION_RECIPIENTS => array(self::SECTION_RECIPIENTS, self::SECTION_PAYMENTS), self::SECTION_RIGHTS => array(self::SECTION_RIGHTS));
    /**
     * Square's privacy notice for people who pay a Square seller without a Square account.
     *
     * @var string
     */
    public const SQUARE_PRIVACY_URL = 'https://squareup.com/legal/general/privacy-no-account';
    /**
     * Constructor.
     *
     * @param list<array<string,list<PrivacyPolicyParagraph>>> $contributions Module paragraphs keyed by section.
     */
    public function __construct(array $contributions = array())
    {
        $this->contributions = $contributions;
    }
    /**
     * Guide with the paragraphs of the accepted modules, in registry order.
     *
     * @param ProModuleInterface[] $modules Accepted modules.
     */
    public static function for_modules(array $modules): self
    {
        return new self(\array_map(static fn(ProModuleInterface $module): array => $module->privacy_policy_paragraphs(), $modules));
    }
    /** The whole entry; unknown section keys from modules are ignored. */
    public function html(): string
    {
        $parts = array('<div class="wp-suggested-text">', self::intro()->html());
        foreach (self::HEADINGS as $heading => $sections) {
            $parts[] = $this->section_html($heading, $sections);
        }
        $parts[] = '</div>';
        return \implode("\n", $parts);
    }
    /**
     * Heading, then the owner guidance, then the text to copy, as in core's own suggested text.
     *
     * @param string   $heading  Heading key.
     * @param string[] $sections Keys rendered under the heading, in order.
     */
    private function section_html(string $heading, array $sections): string
    {
        $tutorials = array();
        $suggested = array();
        $paragraphs = array();
        foreach ($sections as $section) {
            $paragraphs = \array_merge($paragraphs, $this->paragraphs($section));
        }
        foreach ($paragraphs as $paragraph) {
            if ($paragraph->tutorial) {
                $tutorials[] = $paragraph->html();
                continue;
            }
            $suggested[] = $paragraph->html();
        }
        $parts = \array_merge(array('<h2>' . \esc_html(self::heading($heading)) . '</h2>'), $tutorials);
        if (array() !== $suggested) {
            $parts[] = '<strong class="privacy-policy-tutorial">' . \esc_html__('Suggested text:', 'amelia-stay') . ' </strong>';
        }
        return \implode("\n", \array_merge($parts, $suggested));
    }
    /**
     * Core paragraphs of a section followed by the module ones.
     *
     * @param string $section Section key.
     * @return list<PrivacyPolicyParagraph>
     */
    private function paragraphs(string $section): array
    {
        $paragraphs = self::core_paragraphs($section);
        foreach ($this->contributions as $contribution) {
            foreach ($contribution[$section] ?? array() as $paragraph) {
                $paragraphs[] = $paragraph;
            }
        }
        return $paragraphs;
    }
    /**
     * Translated section heading.
     *
     * @param string $section Section key.
     */
    private static function heading(string $section): string
    {
        $headings = array(self::SECTION_COLLECT => \__('What we collect and store', 'amelia-stay'), self::SECTION_PURPOSES => \__('Why we collect it', 'amelia-stay'), self::SECTION_RETENTION => \__('How long we keep it', 'amelia-stay'), self::SECTION_RECIPIENTS => \__('Who receives your data', 'amelia-stay'), self::SECTION_RIGHTS => \__('Your data and your rights', 'amelia-stay'));
        return $headings[$section];
    }
    /** Owner guidance above the first section. */
    private static function intro(): \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph
    {
        return \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('This text describes what Amelia Stay stores about your guests and who receives it. Amelia Stay cannot know how you run your property: check the text, remove what does not apply and add what is missing. It is not legal advice.', 'amelia-stay'));
    }
    /**
     * Core paragraphs of one section.
     *
     * @param string $section Section key.
     * @return list<PrivacyPolicyParagraph>
     */
    private static function core_paragraphs(string $section): array
    {
        switch ($section) {
            case self::SECTION_COLLECT:
                return self::collect();
            case self::SECTION_PURPOSES:
                return self::purposes();
            case self::SECTION_RETENTION:
                return self::retention();
            case self::SECTION_RECIPIENTS:
                return self::recipients();
            case self::SECTION_PAYMENTS:
                return self::payments();
            default:
                return self::rights();
        }
    }
    /**
     * What the booking form and staff store, browser storage and the rate limit.
     *
     * @return list<PrivacyPolicyParagraph>
     */
    private static function collect(): array
    {
        return array(\AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('Amelia Stay sets no cookies of its own and does not store card numbers. Payment scripts that the booking page loads from a payment provider may set that provider’s own cookies.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('When you book with us, we ask for your first name, last name, email address and phone number, and for any special requests. We store them with your booking: the dates, the accommodation, the number of adults and children, the price and your payments.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('While handling your stay, our staff may add your postal address, country of residence, nationality, date of birth, gender, preferred language and notes about your stay.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('When we enable guest registration, we collect your ID document type, number and issuing country. We delete these details when we remove your guest profile.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('If your email address belongs to a user account on this website, we link your guest details to that account.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('While you fill in the booking form, your browser keeps what you entered in this tab, so that the form survives a page reload. Your browser deletes it when you close the tab, and the booking form removes it once your booking is made.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('To protect the booking form from abuse, we count requests per IP address for a short time. The IP address is not stored with your booking.', 'amelia-stay')));
    }
    /**
     * Why the data is used.
     *
     * @return list<PrivacyPolicyParagraph>
     */
    private static function purposes(): array
    {
        return array(\AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('We use this information to take and manage your booking, to send you emails about it, and to record payments and refunds.', 'amelia-stay')));
    }
    /**
     * What Amelia Stay keeps and for how long, with the owner's period as a placeholder.
     *
     * @return list<PrivacyPolicyParagraph>
     */
    private static function retention(): array
    {
        return array(\AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('Amelia Stay does not delete guest or booking data on a schedule. Removing a guest in Amelia Stay hides the guest from your lists, but the record stays in the database. State here how long you keep the data and why, for example the period your tax law sets for financial records.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('Deleting the plugin keeps all data unless “Delete all data when the plugin is deleted” is on in the Amelia Stay settings. Amelia Stay also keeps technical log files and deletes them after 30 days, unless you set another period in its settings.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(
            /* translators: Keep the square brackets: the site owner replaces the bracketed text. */
            \__('We keep your guest details and booking history for as long as we need them to run our property and to meet our legal duties, such as keeping financial records. [State your retention period.]', 'amelia-stay')
        ));
    }
    /**
     * Mail; modules add other recipients, such as the calendar sync.
     *
     * @return list<PrivacyPolicyParagraph>
     */
    private static function recipients(): array
    {
        return array(\AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('If you send mail through an SMTP plugin or a mail provider, name it here.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('Amelia Stay does not send guest data to the services it runs itself, such as the payment connection service and AI setup.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('Emails about your booking are sent through this website’s mail service.', 'amelia-stay')));
    }
    /**
     * Square; the Pro payment modules add their own paragraphs after it.
     *
     * @return list<PrivacyPolicyParagraph>
     */
    private static function payments(): array
    {
        return array(\AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('Keep only the paragraphs for the payment methods you offer.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(\__('If you pay through Square, your card details go straight from your browser to Square; we do not see or store them. Square receives the amount, our booking reference, and your name and email address.', 'amelia-stay'), \__('Read Square’s privacy notice.', 'amelia-stay'), self::SQUARE_PRIVACY_URL));
    }
    /**
     * Who is responsible and how guests ask about their data.
     *
     * @return list<PrivacyPolicyParagraph>
     */
    private static function rights(): array
    {
        return array(\AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::tutorial(\__('Amelia Stay is not yet connected to the WordPress Export Personal Data and Erase Personal Data tools. Handle these requests by hand: you can find and correct a guest’s details in Amelia Stay › Guests, but removing a guest there does not erase the data.', 'amelia-stay')), \AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph::suggested(
            /* translators: Keep the square brackets: the site owner replaces the bracketed text. */
            \__('[Property name] decides how your data is used and is responsible for it. To see, correct or delete the data we hold about you, contact us at [contact details].', 'amelia-stay')
        ));
    }
}
