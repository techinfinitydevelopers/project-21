export interface WPImage {
  sourceUrl: string;
  altText: string;
  title?: string;
}

export interface HeroSection {
  __typename: 'Page_Homepagesections_PageSections_Hero';
  heading: string;
  subheading: string;
  ctaText: string;
  ctaLink: string;
  backgroundImage: WPImage | null;
}

export interface Feature {
  title: string;
  description: string;
  icon: WPImage | null;
}

export interface FeaturesSection {
  __typename: 'Page_Homepagesections_PageSections_Features';
  sectionTitle: string;
  sectionSubtitle: string;
  features: Feature[];
}

export interface Stat {
  value: string;
  label: string;
  suffix: string;
}

export interface StatsSection {
  __typename: 'Page_Homepagesections_PageSections_Stats';
  sectionTitle: string;
  stats: Stat[];
}

export interface GallerySection {
  __typename: 'Page_Homepagesections_PageSections_Gallery';
  sectionTitle: string;
  images: WPImage[];
}

export interface Testimonial {
  quote: string;
  authorName: string;
  authorTitle: string;
  authorImage: WPImage | null;
}

export interface TestimonialsSection {
  __typename: 'Page_Homepagesections_PageSections_Testimonials';
  sectionTitle: string;
  testimonials: Testimonial[];
}

export interface CtaSection {
  __typename: 'Page_Homepagesections_PageSections_Cta';
  heading: string;
  subheading: string;
  buttonText: string;
  buttonLink: string;
  backgroundColour: string;
}

export type PageSection =
  | HeroSection
  | FeaturesSection
  | StatsSection
  | GallerySection
  | TestimonialsSection
  | CtaSection;

export interface HomepageQueryResponse {
  page: {
    id: string;
    title: string;
    homepagesections: {
      pageSections: PageSection[];
    } | null;
  } | null;
}
