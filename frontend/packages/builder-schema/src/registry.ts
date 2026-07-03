import type { z } from 'zod'
import type { FieldDef } from './fields'
import {
  beforeAfterProps,
  benefitsGridProps,
  codOrderFormProps,
  countdownOfferProps,
  ctaActionSchema,
  faqAccordionProps,
  footerProps,
  guaranteeBoxProps,
  heroSingleProductProps,
  pricingOfferProps,
  stickyCtaBarProps,
  testimonialSliderProps,
  videoHeroProps,
  whatsappStripProps,
  type SectionProps,
  type SectionType,
} from './sections'

export interface SectionDefinition<T extends SectionType = SectionType> {
  type: T
  label: string
  description: string
  propsSchema: z.ZodType<SectionProps<T>>
  defaultProps: SectionProps<T>
  fields: FieldDef[]
}

const ctaActionOptions = ctaActionSchema.options.map((value) => ({
  value,
  label: value.replace(/_/g, ' '),
}))

const ctaFields: FieldDef[] = [
  { key: 'ctaText', label: 'Button text', input: 'text' },
  { key: 'ctaAction', label: 'Button action', input: 'select', options: ctaActionOptions },
]

const productBindingFields: FieldDef[] = [
  {
    key: 'productBinding.productId',
    label: 'Bound product ID',
    input: 'number',
    help: 'Product resolved from the store API at render time',
  },
  {
    key: 'productBinding.variantMode',
    label: 'Variant mode',
    input: 'select',
    options: [
      { value: 'single', label: 'Single (default variant)' },
      { value: 'selector', label: 'Variant selector' },
    ],
  },
]

function define<T extends SectionType>(def: SectionDefinition<T>): SectionDefinition<T> {
  return def
}

export const sectionRegistry = {
  hero_single_product: define({
    type: 'hero_single_product',
    label: 'Hero — Single Product',
    description: 'Headline, product image and primary CTA',
    propsSchema: heroSingleProductProps,
    defaultProps: {
      headline: 'Your product headline',
      subheadline: 'A short supporting promise for the offer',
      badgeText: 'Limited offer',
      imageUrl: '',
      ctaText: 'Order Now',
      ctaAction: 'open_order_form',
      productBinding: null,
    },
    fields: [
      { key: 'headline', label: 'Headline', input: 'text' },
      { key: 'subheadline', label: 'Subheadline', input: 'textarea' },
      { key: 'badgeText', label: 'Badge text', input: 'text' },
      { key: 'imageUrl', label: 'Image URL', input: 'url' },
      ...ctaFields,
      ...productBindingFields,
    ],
  }),
  video_hero: define({
    type: 'video_hero',
    label: 'Hero — Video',
    description: 'Video-led hero with CTA',
    propsSchema: videoHeroProps,
    defaultProps: {
      headline: 'Watch how it works',
      subheadline: 'See the product in action',
      videoUrl: '',
      ctaText: 'Order Now',
      ctaAction: 'open_order_form',
      productBinding: null,
    },
    fields: [
      { key: 'headline', label: 'Headline', input: 'text' },
      { key: 'subheadline', label: 'Subheadline', input: 'textarea' },
      { key: 'videoUrl', label: 'Video URL (mp4 or YouTube embed)', input: 'url' },
      ...ctaFields,
      ...productBindingFields,
    ],
  }),
  benefits_grid: define({
    type: 'benefits_grid',
    label: 'Benefits Grid',
    description: 'Feature bullets in a grid',
    propsSchema: benefitsGridProps,
    defaultProps: {
      title: 'Why you will love it',
      items: [
        { emoji: '✅', title: 'Benefit one', description: 'Explain the first benefit' },
        { emoji: '⚡', title: 'Benefit two', description: 'Explain the second benefit' },
        { emoji: '💯', title: 'Benefit three', description: 'Explain the third benefit' },
      ],
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      {
        key: 'items',
        label: 'Benefits',
        input: 'list',
        itemLabel: 'Benefit',
        itemFields: [
          { key: 'emoji', label: 'Emoji / icon', input: 'text' },
          { key: 'title', label: 'Title', input: 'text' },
          { key: 'description', label: 'Description', input: 'textarea' },
        ],
      },
    ],
  }),
  before_after: define({
    type: 'before_after',
    label: 'Before / After',
    description: 'Image comparison',
    propsSchema: beforeAfterProps,
    defaultProps: {
      title: 'Real results',
      beforeImageUrl: '',
      afterImageUrl: '',
      beforeLabel: 'Before',
      afterLabel: 'After',
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      { key: 'beforeImageUrl', label: 'Before image URL', input: 'url' },
      { key: 'afterImageUrl', label: 'After image URL', input: 'url' },
      { key: 'beforeLabel', label: 'Before label', input: 'text' },
      { key: 'afterLabel', label: 'After label', input: 'text' },
    ],
  }),
  testimonial_slider: define({
    type: 'testimonial_slider',
    label: 'Testimonials',
    description: 'Customer social proof',
    propsSchema: testimonialSliderProps,
    defaultProps: {
      title: 'What customers say',
      items: [
        { name: 'Rahim U.', quote: 'Excellent product, delivery was fast!', location: 'Dhaka', rating: 5 },
        { name: 'Fatema K.', quote: 'Exactly as described. Recommended.', location: 'Chattogram', rating: 5 },
      ],
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      {
        key: 'items',
        label: 'Testimonials',
        input: 'list',
        itemLabel: 'Testimonial',
        itemFields: [
          { key: 'name', label: 'Name', input: 'text' },
          { key: 'quote', label: 'Quote', input: 'textarea' },
          { key: 'location', label: 'Location', input: 'text' },
          { key: 'rating', label: 'Rating (1-5)', input: 'number' },
        ],
      },
    ],
  }),
  pricing_offer: define({
    type: 'pricing_offer',
    label: 'Pricing Offer',
    description: 'Price + discount block (prices resolved server-side)',
    propsSchema: pricingOfferProps,
    defaultProps: {
      title: 'Today only offer',
      offerText: 'Free delivery on every order',
      showCompareAtPrice: true,
      ctaText: 'Claim Offer',
      ctaAction: 'open_order_form',
      productBinding: null,
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      { key: 'offerText', label: 'Offer text', input: 'text' },
      { key: 'showCompareAtPrice', label: 'Show compare-at price', input: 'boolean' },
      ...ctaFields,
      ...productBindingFields,
    ],
  }),
  cod_order_form: define({
    type: 'cod_order_form',
    label: 'COD Order Form',
    description: 'Cash-on-delivery order form',
    propsSchema: codOrderFormProps,
    defaultProps: {
      title: 'Order now — pay on delivery',
      subtitle: 'Fill in your details, we will call to confirm',
      fields: ['name', 'phone', 'address', 'district', 'upazila'],
      buttonText: 'Confirm Order',
      successMessage: 'Thank you! We will call you shortly to confirm your order.',
      productBinding: null,
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      { key: 'subtitle', label: 'Subtitle', input: 'text' },
      {
        key: 'fields',
        label: 'Form fields',
        input: 'string-list',
        options: [
          { value: 'name', label: 'Name' },
          { value: 'phone', label: 'Phone' },
          { value: 'address', label: 'Address' },
          { value: 'district', label: 'District' },
          { value: 'upazila', label: 'Upazila' },
          { value: 'email', label: 'Email' },
          { value: 'notes', label: 'Notes' },
        ],
      },
      { key: 'buttonText', label: 'Button text', input: 'text' },
      { key: 'successMessage', label: 'Success message', input: 'textarea' },
      ...productBindingFields,
    ],
  }),
  sticky_cta_bar: define({
    type: 'sticky_cta_bar',
    label: 'Sticky CTA Bar',
    description: 'Mobile sticky buy bar',
    propsSchema: stickyCtaBarProps,
    defaultProps: {
      text: 'Special price ends soon',
      buttonText: 'Order Now',
      ctaAction: 'open_order_form',
    },
    fields: [
      { key: 'text', label: 'Bar text', input: 'text' },
      { key: 'buttonText', label: 'Button text', input: 'text' },
      { key: 'ctaAction', label: 'Button action', input: 'select', options: ctaActionOptions },
    ],
  }),
  whatsapp_strip: define({
    type: 'whatsapp_strip',
    label: 'WhatsApp Strip',
    description: 'WhatsApp CTA with prefilled message',
    propsSchema: whatsappStripProps,
    defaultProps: {
      title: 'Questions? Chat with us',
      phoneNumber: '8801700000000',
      message: 'Hi! I want to know more about your product.',
      buttonText: 'Chat on WhatsApp',
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      { key: 'phoneNumber', label: 'WhatsApp number (intl format)', input: 'text' },
      { key: 'message', label: 'Prefilled message', input: 'textarea' },
      { key: 'buttonText', label: 'Button text', input: 'text' },
    ],
  }),
  faq_accordion: define({
    type: 'faq_accordion',
    label: 'FAQ',
    description: 'Frequently asked questions',
    propsSchema: faqAccordionProps,
    defaultProps: {
      title: 'Frequently asked questions',
      items: [
        { question: 'How long does delivery take?', answer: 'Inside Dhaka 1-2 days, outside Dhaka 2-4 days.' },
        { question: 'Can I pay on delivery?', answer: 'Yes, cash on delivery is available nationwide.' },
      ],
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      {
        key: 'items',
        label: 'Questions',
        input: 'list',
        itemLabel: 'Question',
        itemFields: [
          { key: 'question', label: 'Question', input: 'text' },
          { key: 'answer', label: 'Answer', input: 'textarea' },
        ],
      },
    ],
  }),
  guarantee_box: define({
    type: 'guarantee_box',
    label: 'Guarantee Box',
    description: 'Trust / refund promise',
    propsSchema: guaranteeBoxProps,
    defaultProps: {
      title: '7-day easy return',
      description: 'Not happy with the product? Return it within 7 days for a full refund.',
      badgeText: '100% money back',
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      { key: 'description', label: 'Description', input: 'textarea' },
      { key: 'badgeText', label: 'Badge text', input: 'text' },
    ],
  }),
  countdown_offer: define({
    type: 'countdown_offer',
    label: 'Countdown Offer',
    description: 'Urgency timer',
    propsSchema: countdownOfferProps,
    defaultProps: {
      title: 'Offer ends in',
      endsAt: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString(),
      expiredText: 'Offer ended — but you can still order at the regular price',
    },
    fields: [
      { key: 'title', label: 'Title', input: 'text' },
      { key: 'endsAt', label: 'Ends at (ISO datetime)', input: 'text' },
      { key: 'expiredText', label: 'Text after expiry', input: 'text' },
    ],
  }),
  footer: define({
    type: 'footer',
    label: 'Footer',
    description: 'Links + legal note',
    propsSchema: footerProps,
    defaultProps: {
      shopName: '',
      note: 'All rights reserved.',
      links: [],
    },
    fields: [
      { key: 'shopName', label: 'Shop name', input: 'text' },
      { key: 'note', label: 'Note', input: 'text' },
      {
        key: 'links',
        label: 'Links',
        input: 'list',
        itemLabel: 'Link',
        itemFields: [
          { key: 'label', label: 'Label', input: 'text' },
          { key: 'url', label: 'URL', input: 'text' },
        ],
      },
    ],
  }),
} satisfies { [T in SectionType]: SectionDefinition<T> }

export type SectionRegistry = typeof sectionRegistry

export const sectionTypes = Object.keys(sectionRegistry) as SectionType[]

export function getSectionDefinition<T extends SectionType>(type: T): SectionRegistry[T] {
  return sectionRegistry[type]
}

let sectionIdCounter = 0

/** Create a new section instance of the given type with default props. */
export function createSection<T extends SectionType>(
  type: T,
): { id: string; type: T; props: SectionProps<T> } {
  sectionIdCounter += 1
  return {
    id: `${type.replace(/_/g, '-')}-${Date.now().toString(36)}-${sectionIdCounter}`,
    type,
    props: structuredClone(sectionRegistry[type].defaultProps) as SectionProps<T>,
  }
}
