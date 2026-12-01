require 'erb'
require 'base64'
require 'json'
require 'ostruct'

template_b64 = ARGV[0] || ''
raw_input = Base64.decode64(template_b64).force_encoding('UTF-8')

class CMSContext
  attr_accessor :brand, :campaign, :metrics, :author, :site

  def initialize(custom = nil)
    @brand = OpenStruct.new(
      name: "Fieldwork",
      slug: "fieldwork",
      domain: "fieldworkapp.com",
      tagline: "Job scheduling and dispatch software for trade contractors",
      support_email: "support@fieldworkapp.com"
    )
    @campaign = OpenStruct.new(
      code: "ANNUAL20",
      discount: "20% off annual plans",
      expiry: "Dec 31, 2026",
      cta_text: "Start 14-day free trial",
      tier: "Team Plan"
    )
    @metrics = OpenStruct.new(
      customers_count: "3,400+",
      uptime: "99.98%",
      avg_setup: "15 minutes"
    )
    @author = OpenStruct.new(
      name: "Diane Kowalski",
      role: "Product Marketing",
      email: "diane@fieldworkapp.com"
    )
    @site = OpenStruct.new(
      name: "Fieldwork",
      domain: "fieldworkapp.com",
      region: "us-west-2"
    )

    if custom.is_a?(Hash)
      apply_overrides(@brand, custom['brand'])
      apply_overrides(@campaign, custom['campaign'])
      apply_overrides(@metrics, custom['metrics'])
      apply_overrides(@author, custom['author'])
      apply_overrides(@site, custom['site'])
    end
  end

  def apply_overrides(target, data)
    return unless data.is_a?(Hash)
    data.each do |k, v|
      target.send("#{k}=", v) if k.to_s.match?(/\A[a-zA-Z_][a-zA-Z0-9_]*\z/)
    end
  end

  def get_binding
    binding
  end
end

begin
  template_str = raw_input
  custom_ctx = nil

  if raw_input.lstrip.start_with?('{')
    begin
      parsed = JSON.parse(raw_input)
      if parsed.is_a?(Hash) && parsed.key?('template')
        template_str = parsed['template'].to_s
        custom_ctx = parsed['context']
      end
    rescue JSON::ParserError
      # Not JSON, treat as raw ERB template
    end
  end

  context = CMSContext.new(custom_ctx)
  renderer = ERB.new(template_str, trim_mode: '-')
  output = renderer.result(context.get_binding)
  print output
rescue => e
  print "Template error: #{e.message}"
end
