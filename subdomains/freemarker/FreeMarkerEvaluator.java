import freemarker.template.*;
import java.io.*;
import java.nio.charset.StandardCharsets;
import java.util.*;

public class FreeMarkerEvaluator {
    public static void main(String[] args) {
        if (args.length == 0) {
            System.out.print("");
            return;
        }

        String rawInput = args[0];
        if ("--base64".equals(args[0]) && args.length > 1) {
            byte[] decoded = Base64.getDecoder().decode(args[1]);
            rawInput = new String(decoded, StandardCharsets.UTF_8);
        }

        try {
            Configuration cfg = new Configuration(Configuration.VERSION_2_3_32);
            cfg.setDefaultEncoding("UTF-8");
            cfg.setTemplateExceptionHandler(TemplateExceptionHandler.RETHROW_HANDLER);
            cfg.setLogTemplateExceptions(false);
            cfg.setWrapUncheckedExceptions(true);
            cfg.setNumberFormat("computer");

            Map<String, Object> data = new HashMap<>();

            Map<String, Object> user = new HashMap<>();
            user.put("name", "Jordan Hayes");
            user.put("firstName", "Jordan");
            user.put("lastName", "Hayes");
            user.put("email", "jhayes@northbridgefreight.com");
            user.put("company", "Northbridge Freight");
            data.put("user", user);

            Map<String, Object> survey = new HashMap<>();
            survey.put("id", "FBK-2026-9042");
            survey.put("product", "Team Workspace");
            survey.put("score", "10/10");
            survey.put("submittedAt", "Nov 30, 2026");
            data.put("survey", survey);

            Map<String, Object> company = new HashMap<>();
            company.put("name", "PulseFeedback");
            company.put("supportEmail", "support@pulsefeedback.io");
            data.put("company", company);

            String templateStr = rawInput;
            if (args.length >= 4 && "--ctx".equals(args[2])) {
                String ctxJson = new String(Base64.getDecoder().decode(args[3]), StandardCharsets.UTF_8);
                applySimpleContext(ctxJson, user, survey, company);
            }

            Template t = new Template("receipt", new StringReader(templateStr), cfg);
            StringWriter out = new StringWriter();
            t.process(data, out);
            System.out.print(out.toString());
        } catch (Exception e) {
            System.out.print("Template error: " + e.getMessage());
        }
    }

    private static void applySimpleContext(String json, Map<String, Object> user, Map<String, Object> survey, Map<String, Object> company) {
        // Minimal key-value extraction for flat "group.key":"value" pairs passed from PHP
        if (json == null || json.isEmpty()) return;
        String trimmed = json.trim();
        if (!trimmed.startsWith("{") || !trimmed.endsWith("}")) return;
        String body = trimmed.substring(1, trimmed.length() - 1);
        List<String> entries = splitJsonEntries(body);
        for (String entry : entries) {
            int colon = entry.indexOf(':');
            if (colon <= 0) continue;
            String k = unquote(entry.substring(0, colon).trim());
            String v = unquote(entry.substring(colon + 1).trim());
            if (k.startsWith("user.")) {
                user.put(k.substring(5), v);
            } else if (k.startsWith("survey.")) {
                survey.put(k.substring(7), v);
            } else if (k.startsWith("company.")) {
                company.put(k.substring(8), v);
            }
        }
    }

    private static List<String> splitJsonEntries(String s) {
        List<String> out = new ArrayList<>();
        StringBuilder cur = new StringBuilder();
        boolean inQuotes = false;
        boolean escaped = false;
        for (int i = 0; i < s.length(); i++) {
            char c = s.charAt(i);
            if (escaped) {
                cur.append(c);
                escaped = false;
            } else if (c == '\\') {
                cur.append(c);
                escaped = true;
            } else if (c == '"') {
                cur.append(c);
                inQuotes = !inQuotes;
            } else if (c == ',' && !inQuotes) {
                out.add(cur.toString());
                cur.setLength(0);
            } else {
                cur.append(c);
            }
        }
        if (cur.length() > 0) out.add(cur.toString());
        return out;
    }

    private static String unquote(String s) {
        if (s.length() >= 2 && s.startsWith("\"") && s.endsWith("\"")) {
            s = s.substring(1, s.length() - 1);
        }
        return s.replace("\\\"", "\"").replace("\\\\", "\\").replace("\\n", "\n").replace("\\r", "\r").replace("\\t", "\t");
    }
}
