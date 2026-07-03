import { z } from 'zod'
import { sectionSchema } from './sections'

export const pageTypeSchema = z.enum([
  'single_product_cod',
  'single_product_checkout',
  'catalog',
  'lead',
])

export type PageType = z.infer<typeof pageTypeSchema>

export const themeSchema = z.object({
  primaryColor: z.string(),
  accentColor: z.string(),
  fontHeading: z.string(),
  fontBody: z.string(),
})

export type PageTheme = z.infer<typeof themeSchema>

export const seoSchema = z.object({
  title: z.string(),
  description: z.string(),
  ogImage: z.string().nullable(),
})

export type PageSeo = z.infer<typeof seoSchema>

export const pageSettingsSchema = z.object({
  stickyOrderButton: z.boolean(),
  whatsappEnabled: z.boolean(),
  animationIntensity: z.enum(['none', 'subtle', 'lively']),
})

export type PageSettings = z.infer<typeof pageSettingsSchema>

export const pageSchema = z
  .object({
    pageType: pageTypeSchema,
    templateKey: z.string().nullable(),
    theme: themeSchema,
    seo: seoSchema,
    settings: pageSettingsSchema,
    sections: z.array(sectionSchema).min(1),
  })
  .superRefine((page, ctx) => {
    const seen = new Set<string>()
    page.sections.forEach((section, index) => {
      if (seen.has(section.id)) {
        ctx.addIssue({
          code: 'custom',
          message: `Duplicate section id "${section.id}"`,
          path: ['sections', index, 'id'],
        })
      }
      seen.add(section.id)
    })
  })

export type PageDocument = z.infer<typeof pageSchema>

export const defaultTheme: PageTheme = {
  primaryColor: '#111827',
  accentColor: '#ef4444',
  fontHeading: 'Inter',
  fontBody: 'Inter',
}

export const defaultSettings: PageSettings = {
  stickyOrderButton: true,
  whatsappEnabled: false,
  animationIntensity: 'subtle',
}

/** Validate an unknown payload; returns typed document or throws ZodError. */
export function parsePageDocument(input: unknown): PageDocument {
  return pageSchema.parse(input)
}

export function safeParsePageDocument(input: unknown) {
  return pageSchema.safeParse(input)
}
