import { gql } from 'graphql-request';

export const HOMEPAGE_QUERY = gql`
  query GetHomepage {
    page(id: "/", idType: URI) {
      id
      title
      homepagesections {
        pageSections {
          ... on Page_Homepagesections_PageSections_Hero {
            __typename
            heading
            subheading
            ctaText
            ctaLink
            backgroundImage {
              sourceUrl
              altText
            }
          }
          ... on Page_Homepagesections_PageSections_Features {
            __typename
            sectionTitle
            sectionSubtitle
            features {
              title
              description
              icon {
                sourceUrl
                altText
              }
            }
          }
          ... on Page_Homepagesections_PageSections_Stats {
            __typename
            sectionTitle
            stats {
              value
              label
              suffix
            }
          }
          ... on Page_Homepagesections_PageSections_Gallery {
            __typename
            sectionTitle
            images {
              sourceUrl
              altText
              title
            }
          }
          ... on Page_Homepagesections_PageSections_Testimonials {
            __typename
            sectionTitle
            testimonials {
              quote
              authorName
              authorTitle
              authorImage {
                sourceUrl
                altText
              }
            }
          }
          ... on Page_Homepagesections_PageSections_Cta {
            __typename
            heading
            subheading
            buttonText
            buttonLink
            backgroundColour
          }
        }
      }
    }
  }
`;
