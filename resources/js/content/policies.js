/**
 * Store policies (English only, by request). Values that the admin can change
 * (fees, contact details, legal name…) come from the settings store via `c`,
 * so the pages never go out of date.
 *
 * Each page: { sections: [{ h, p?: string[], ul?: string[] }] }
 *
 * NOTE: written for a small Indian food business selling online (Consumer
 * Protection (E-Commerce) Rules 2020, DPDP Act 2023). Have it reviewed by
 * your CA / advisor before launch, and update UPDATED when you change it.
 */

export const POLICY_PAGES = ['shipping', 'refund', 'terms', 'privacy'];

export const UPDATED = '12 December 2026';

export const TITLES = {
    shipping: 'Shipping Policy',
    refund: 'Refund & Cancellation Policy',
    terms: 'Terms & Conditions',
    privacy: 'Privacy Policy',
};

const money = (n) => `₹${Number(n || 0).toLocaleString('en-IN')}`;

/**
 * c = { store, legal, phone, email, address, hours, feesEnabled, fee, free, codEnabled, codMax, codAreas, upiEnabled, upiOnline, upiManual, grievance }
 * upiOnline = UPI through Razorpay (auto-confirmed, auto-refunded); upiManual = scan our QR + upload screenshot.
 */
const en = {
    shipping: (c) => ({
        sections: [
            {
                h: 'Where we deliver',
                p: [`We deliver across India through trusted courier partners and India Post. A few remote PIN codes may take longer or may not be serviceable — if so, we will call you before shipping and refund anything you have paid.`],
            },
            {
                h: 'When your order is packed',
                p: [
                    'Our products are roasted and ground in small batches, so we pack your order fresh.',
                    `Orders are packed and handed to the courier within 1–2 business days after they are confirmed. ${c.upiOnline ? 'UPI orders are confirmed automatically as soon as your payment succeeds.' : c.upiManual ? 'UPI orders are confirmed once we have verified your payment (usually within a few working hours).' : ''}`,
                ],
            },
            {
                h: 'Delivery time',
                ul: [
                    'Within Tamil Nadu: 2–4 business days after dispatch.',
                    'Other states: 4–8 business days after dispatch.',
                    'Remote areas, festivals, heavy rain or courier delays can add a few days. We will keep you informed.',
                ],
            },
            {
                h: 'Shipping charges',
                p: !c.feesEnabled
                    ? ['Delivery fees may vary based on your location.']
                    : [
                          c.free > 0
                              ? `A delivery charge of ${money(c.fee)} applies per order. Delivery is free for orders of ${money(c.free)} or more.`
                              : `A delivery charge of ${money(c.fee)} applies per order.`,
                          'The exact charge is always shown in your cart and at checkout before you place the order.',
                      ],
            },
            {
                h: 'Tracking your order',
                p: ['You can follow every step — confirmed, packed, shipped, delivered — under My Orders. When your parcel is shipped we may also share the courier tracking number by phone or WhatsApp.'],
            },
            {
                h: 'Address and delivery attempts',
                ul: [
                    'Please check your address, PIN code and mobile number carefully. The address cannot be changed once the parcel is shipped.',
                    'If the courier cannot reach you and the parcel comes back to us, we will contact you. Re-shipping may carry the delivery charge again.',
                    c.codEnabled ? 'For Cash on Delivery, please keep the exact amount ready.' : null,
                ],
            },
            {
                h: 'Damaged or tampered parcels',
                p: ['If the outer packet looks torn, wet or tampered with, please do not accept it, or take photos while opening it. Report it to us within 48 hours of delivery and we will replace or refund it — see our Refund & Cancellation Policy.'],
            },
        ],
    }),

    refund: (c) => ({
        sections: [
            {
                h: 'Cancelling your order',
                ul: [
                    'You can cancel an order yourself from My Orders while it is “Pending” or “Confirmed”, i.e. before it is packed.',
                    'Once an order is packed or shipped it can no longer be cancelled online. Please call us and we will do our best to help.',
                    `We may cancel an order if a product is out of stock, the address cannot be served${c.upiOnline ? ', or the UPI payment was not completed in time' : c.upiManual ? ', or the UPI payment could not be verified' : ''}. You will see the reason under My Orders and receive a full refund of anything you have paid.`,
                ],
            },
            {
                h: 'Returns',
                p: [
                    'Our products are food. For hygiene and safety we cannot accept returns of opened packs or returns because of a change of mind.',
                    'We will gladly replace the product or refund you in full if:',
                ],
                ul: [
                    'the pack arrived damaged, torn or leaking;',
                    'you received the wrong product or pack size, or an item was missing;',
                    'the product was past its best-before date on delivery.',
                ],
            },
            {
                h: 'How to report a problem',
                p: [`Contact us within 48 hours of delivery at ${c.phone} or ${c.email} with your order number and clear photos (an unboxing video helps). We will reply within 2 business days and arrange a replacement or refund — you will not be asked to send back a damaged food pack.`],
            },
            {
                h: 'Refunds',
                ul: [
                    c.upiOnline ? 'UPI orders: the refund is started automatically through our payment partner Razorpay to the same UPI / bank account you paid from. Banks usually take 5–7 business days to show it.' : null,
                    c.upiManual ? 'UPI orders: refunded to the same UPI account / bank account you paid from, within 5–7 business days of the cancellation or approval of your claim.' : null,
                    c.codEnabled ? 'Cash on Delivery orders: refunded by UPI or bank transfer to the account you share with us, within 5–7 business days of approval.' : null,
                    'If the problem was our mistake, the delivery charge is refunded too.',
                    'Your order page shows the payment status as “Refunded” once the refund is sent.',
                ],
            },
            c.upiOnline && {
                h: 'If your UPI payment failed or money was debited twice',
                p: [`If money was debited but your order still shows "Pending", it is normally confirmed automatically within a few minutes. If the order could not be confirmed (for example it was cancelled because the payment took too long), the amount is refunded automatically. If you do not see the refund within 7 business days, contact us with your order number and we will trace it with Razorpay.`],
            },
            c.upiManual && {
                h: 'If your UPI payment was not accepted',
                p: ['We confirm a UPI order only after the money appears in our bank account. If we cannot find your payment (for example the amount is different or the screenshot does not match), the order is cancelled and the reason is shown under My Orders. If money was debited from your account, please send us your bank statement or the UPI transaction ID — we will check and either reinstate the order or refund you within 5–7 business days.'],
            },
        ].filter(Boolean),
    }),

    terms: (c) => ({
        sections: [
            {
                h: 'About these terms',
                p: [`This website is run by ${c.legal} (“${c.store}”, “we”, “us”). By using the site or placing an order you agree to these terms, together with our Shipping, Refund & Cancellation and Privacy policies.`],
            },
            {
                h: 'Your account',
                ul: [
                    'You must be 18 or older, or use the site with the help of a parent or guardian.',
                    'Please give correct details — name, mobile number and delivery address — and keep your password safe. You are responsible for orders placed from your account.',
                ],
            },
            {
                h: 'Our products',
                ul: [
                    'Our health mixes are traditional foods made in small batches from millets, heritage rice and pulses. Colour, texture and taste can vary slightly from batch to batch; photos are for illustration.',
                    'Ingredients are listed on every product page and pack. Please check them if you have a food allergy.',
                    'Our products are foods, not medicines. Traditional benefits we mention are not medical claims. If you are pregnant, have a medical condition or are feeding a young child, please ask your doctor first.',
                    'Store in a cool, dry place in an air-tight container and use before the best-before date.',
                ],
            },
            {
                h: 'Prices',
                p: ['All prices are in Indian Rupees and include applicable taxes. The delivery charge is shown before you order. We may change prices at any time, but you pay the price shown when you placed your order. If a price was shown wrongly because of an obvious error, we may cancel the order and refund you in full.'],
            },
            {
                h: 'Orders and payment',
                ul: [
                    'Placing an order is an offer to buy. A contract is formed when we confirm the order.',
                    c.codEnabled ? `Cash on Delivery is available for orders up to ${money(c.codMax)}${c.codAreas ? ` within our local delivery area (${c.codAreas}). Orders sent by courier to other places must be paid online by UPI` : ''}.` : null,
                    c.upiOnline
                        ? 'For UPI, pay in the secure Razorpay window that opens at checkout, using any UPI app. If the payment is not completed within the time shown, the order is cancelled and the items are released. We never see your UPI PIN and will never ask for it.'
                        : c.upiManual
                        ? 'For UPI, pay the exact amount to the UPI ID / QR shown at checkout and upload the payment screenshot. The order is confirmed only after we verify the payment. Never pay to any other UPI ID, and never share your UPI PIN — we will never ask for it.'
                        : null,
                    'We may refuse or cancel an order (for example stock issues, an unserviceable address or suspected fraud). Any amount paid is refunded in full.',
                ],
            },
            {
                h: 'Delivery, cancellation and refunds',
                p: ['Please see our Shipping Policy and Refund & Cancellation Policy.'],
            },
            {
                h: 'Reviews',
                p: ['Reviews must be honest and about the product. We may hide reviews that are abusive, off-topic or contain personal information.'],
            },
            {
                h: 'Intellectual property',
                p: [`The name ${c.store}, our logo, photos and text on this site belong to us and may not be copied for commercial use without permission.`],
            },
            {
                h: 'Liability',
                p: ['To the extent the law allows, our total liability for any order is limited to the amount you paid for that order. We are not responsible for losses caused by storing or using the product against the instructions, or by events outside our control.'],
            },
            {
                h: 'Law and disputes',
                p: ['These terms are governed by the laws of India. Disputes are subject to the jurisdiction of the courts in Tamil Nadu. Please contact us first — most issues are sorted out quickly.'],
            },
            grievance(c),
        ],
    }),

    privacy: (c) => ({
        sections: [
            {
                h: 'Who we are',
                p: [`${c.legal} (“${c.store}”, “we”) runs this website. This policy explains what personal data we collect, why, and how we protect it, in line with the Digital Personal Data Protection Act, 2023.`],
            },
            {
                h: 'What we collect',
                ul: [
                    'Account details: name, email address, mobile number and password (stored only in encrypted, hashed form).',
                    'Delivery addresses you save.',
                    'Orders: products, amounts, order notes and status history.',
                    c.upiOnline ? 'UPI payments: the payment and refund IDs from our payment partner Razorpay, which processes your payment under its own privacy policy.' : null,
                    c.upiManual ? 'UPI payments: the screenshot and transaction ID you upload to prove payment.' : null,
                    'Product reviews and ratings you write.',
                    'Basic technical data such as browser type and IP address, kept in server logs for security.',
                ],
            },
            {
                h: 'Why we use it',
                ul: [
                    'To take, verify, pack and deliver your orders and to contact you about them.',
                    'To answer your questions and handle cancellations, returns and refunds.',
                    'To prevent fraud and keep the site secure.',
                    'To keep accounting and tax records required by law.',
                ],
                p: ['We do not sell or rent your personal data, and we do not send it to advertisers.'],
            },
            {
                h: 'Who we share it with',
                ul: [
                    'Courier partners — your name, mobile number and delivery address, only to deliver your parcel.',
                    'Banks / payment providers — only what is needed to verify or refund a payment.',
                    'Government authorities — only when the law requires it.',
                ],
            },
            {
                h: 'Payments',
                p: [`We never see or store your card details, net-banking login or UPI PIN.${c.upiManual ? ' Payment screenshots are stored privately and can be seen only by you and our authorised staff.' : ''} We will never ask for your UPI PIN or OTP.`],
            },
            {
                h: 'Cookies and browser storage',
                p: ['We use your browser’s local storage to keep you signed in, remember your cart and your language choice. We do not use advertising or tracking cookies.'],
            },
            {
                h: 'How long we keep it',
                p: ['We keep your account data while your account is active. Order and invoice records are kept for the period required by tax law (currently up to 8 years), after which they are deleted.'],
            },
            {
                h: 'Security',
                p: ['The site uses HTTPS encryption, passwords are hashed, and access to customer data is limited to authorised staff.'],
            },
            {
                h: 'Your rights',
                ul: [
                    'See and correct your details any time from My Account.',
                    'Ask us for a copy of your data, or ask us to delete your account. We will act within 30 days, except for records we must keep by law.',
                    'Withdraw consent for optional uses at any time.',
                ],
            },
            {
                h: 'Children',
                p: ['This site is meant for adults. Children should use it only with a parent or guardian.'],
            },
            {
                h: 'Changes',
                p: ['If we change this policy we will update it on this page with a new date.'],
            },
            grievance(c),
        ],
    }),
};

function grievance(c) {
    return {
        h: 'Grievance officer',
        p: [
            `If you have a complaint, please contact our Grievance Officer${c.grievance ? `, ${c.grievance}` : ''}, at ${c.email} or ${c.phone} (${c.hours}). Address: ${c.address}.`,
            'We acknowledge every complaint within 48 hours and resolve it within one month.',
        ],
    };
}

/** Sections for a page, with list items that don't apply removed. */
export function policyContent(page, ctx) {
    const build = en[page];
    if (!build) return null;
    const { sections } = build(ctx);

    return sections.map((s) => ({ ...s, ul: s.ul?.filter(Boolean), p: s.p?.filter(Boolean) }));
}
