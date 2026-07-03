import { z } from 'zod'

/** Shared fragments */

export const productBindingSchema = z.object({
  productId: z.number().int().positive(),
  variantMode: z.enum(['single', 'selector']),
  defaultVariantId: z.number().int().positive().nullable().optional(),
})

export type ProductBinding = z.infer<typeof productBindingSchema>

export const ctaActionSchema = z.enum([
  'scroll_to_section',
  'open_order_form',
  'add_to_cart',
  'whatsapp',
  'external_url',
])

export type CtaAction = z.infer<typeof ctaActionSchema>

/** Per-section prop schemas (MVP registry per docs/page-schema-spec.md) */

export const heroSingleProductProps = z.object({
  headline: z.string().min(1),
  subheadline: z.string().optional(),
  badgeText: z.string().optional(),
  imageUrl: z.string().optional(),
  ctaText: z.string().min(1),
  ctaAction: ctaActionSchema,
  ctaTargetUrl: z.string().optional(),
  productBinding: productBindingSchema.nullable().optional(),
})

export const videoHeroProps = z.object({
  headline: z.string().min(1),
  subheadline: z.string().optional(),
  videoUrl: z.string().min(1),
  ctaText: z.string().min(1),
  ctaAction: ctaActionSchema,
  productBinding: productBindingSchema.nullable().optional(),
})

export const benefitsGridProps = z.object({
  title: z.string().optional(),
  items: z
    .array(
      z.object({
        emoji: z.string().optional(),
        title: z.string().min(1),
        description: z.string().optional(),
      }),
    )
    .min(1),
})

export const beforeAfterProps = z.object({
  title: z.string().optional(),
  beforeImageUrl: z.string().min(1),
  afterImageUrl: z.string().min(1),
  beforeLabel: z.string(),
  afterLabel: z.string(),
})

export const testimonialSliderProps = z.object({
  title: z.string().optional(),
  items: z
    .array(
      z.object({
        name: z.string().min(1),
        quote: z.string().min(1),
        location: z.string().optional(),
        rating: z.number().int().min(1).max(5).optional(),
      }),
    )
    .min(1),
})

export const pricingOfferProps = z.object({
  title: z.string().optional(),
  offerText: z.string().optional(),
  showCompareAtPrice: z.boolean(),
  ctaText: z.string().min(1),
  ctaAction: ctaActionSchema,
  productBinding: productBindingSchema.nullable().optional(),
})

export const codOrderFormFieldSchema = z.enum([
  'name',
  'phone',
  'address',
  'district',
  'upazila',
  'email',
  'notes',
])

export type CodOrderFormField = z.infer<typeof codOrderFormFieldSchema>

export const codOrderFormProps = z.object({
  title: z.string().optional(),
  subtitle: z.string().optional(),
  fields: z.array(codOrderFormFieldSchema).min(2),
  buttonText: z.string().min(1),
  successMessage: z.string().optional(),
  productBinding: productBindingSchema.nullable().optional(),
})

export const stickyCtaBarProps = z.object({
  text: z.string().min(1),
  buttonText: z.string().min(1),
  ctaAction: ctaActionSchema,
})

export const whatsappStripProps = z.object({
  title: z.string().optional(),
  phoneNumber: z.string().min(5),
  message: z.string(),
  buttonText: z.string().min(1),
})

export const faqAccordionProps = z.object({
  title: z.string().optional(),
  items: z
    .array(
      z.object({
        question: z.string().min(1),
        answer: z.string().min(1),
      }),
    )
    .min(1),
})

export const guaranteeBoxProps = z.object({
  title: z.string().min(1),
  description: z.string().min(1),
  badgeText: z.string().optional(),
})

export const countdownOfferProps = z.object({
  title: z.string().min(1),
  endsAt: z.string().min(1),
  expiredText: z.string(),
})

export const footerProps = z.object({
  shopName: z.string().optional(),
  note: z.string().optional(),
  links: z
    .array(
      z.object({
        label: z.string().min(1),
        url: z.string().min(1),
      }),
    )
    .optional(),
})

/** Section envelope + discriminated union */

const sectionId = z.string().min(1).max(64)

function section<T extends string, P extends z.ZodType>(type: T, props: P) {
  return z.object({
    id: sectionId,
    type: z.literal(type),
    props,
  })
}

export const sectionSchema = z.discriminatedUnion('type', [
  section('hero_single_product', heroSingleProductProps),
  section('video_hero', videoHeroProps),
  section('benefits_grid', benefitsGridProps),
  section('before_after', beforeAfterProps),
  section('testimonial_slider', testimonialSliderProps),
  section('pricing_offer', pricingOfferProps),
  section('cod_order_form', codOrderFormProps),
  section('sticky_cta_bar', stickyCtaBarProps),
  section('whatsapp_strip', whatsappStripProps),
  section('faq_accordion', faqAccordionProps),
  section('guarantee_box', guaranteeBoxProps),
  section('countdown_offer', countdownOfferProps),
  section('footer', footerProps),
])

export type PageSection = z.infer<typeof sectionSchema>
export type SectionType = PageSection['type']

export type SectionOfType<T extends SectionType> = Extract<PageSection, { type: T }>
export type SectionProps<T extends SectionType> = SectionOfType<T>['props']
