(function ($, window) {
  'use strict';

  // Random number
  function rand(min, max) { return Math.round(Math.random() * (max - min) + min); }

  var has_iti = window.joinchat_iti?.hasITI();
  var joinchat_obj = {
    $div: null,
    $: function (sel) { return $(sel || this.$div, this.$div); },
  };

  var joinchat_dialog = {
    init: function () {
      var that = this;

      // Store dialog messages
      this.step_number = 0;
      this.step = null;
      this.msg = 0;

      // Set joinchat_dialog context as this
      $.each(this, function (name, func) { if (typeof func == 'function') that[name] = func.bind(that); });

      // DOM nodes
      this.$dialog = joinchat_obj.$('.joinchat__dialog');
      this.$scroll = $('html,body');
      this.$last_msg = null;

      this.saved = {};
    },

    // Start
    startDialog: function () {
      this.loadStep();
      // Add options listener
      this.$dialog.on('click keydown', '.joinchat__option', this.listenOption);
      // Disable focus/change on readonly fields
      this.$dialog.on('click', 'input[type="checkbox"][readonly]', function () { return false; });
      this.$dialog.on('focus', 'input[readonly],textarea[readonly]', function () { this.blur(); });
    },

    // Load funnel step
    loadStep: function (number) {
      this.step_number = number || 0;
      this.step = joinchat_steps[this.step_number] || null;
      this.msg = 0;
      this.$validate = null;
      if (!!this.step) this.nextMessage();
      else console.log("Joinchat: missing step " + number);
    },

    // Load step next message
    nextMessage: function () {
      var msg = this.step.content[this.msg] || false;
      if (typeof msg == 'function') msg = msg.call(this);
      if (msg) {
        this.loading();
        this.delay(function () {
          this.addMessage(msg);
          this.msg++;
          this.delay(this.nextMessage);
        }, (msg.split(/\s+/).length * 60) + rand(100, 200)); // Delay (word count * time) + random delay
      } else {
        this.options();
      }
    },

    // Append message to dialog
    addMessage: function (msg, cls) {
      var $msg = $('<div class="joinchat__message ' + (cls || '') + '">' + msg + '</div>');
      if (msg && $msg.text().trim() == '') $msg.addClass('joinchat__message--media');
      if (this.$last_msg && this.$last_msg.hasClass('joinchat__message--loading')) this.$last_msg.remove();
      this.$dialog.append($msg);
      this.addInput($msg, msg);
      this.scrollTo($msg);
      this.$last_msg = $msg;
    },

    // Append message loading...
    loading: function () {
      this.addMessage('', 'joinchat__message--loading');
    },

    // Append options
    options: function () {
      if (this.step.options.length == 0) return;
      if (this.step.options.length == 1 && this.step.options[0].text == '') {
        this.doOption(this.step.options[0]);
      } else {
        var msg = this.step.note ? '<div class="joinchat__note">' + this.step.note + '</div>' : '', n = this.step_number, that = this;
        $.each(this.step.options, function (i, option) {
          if (option.type == 'contact') that.doOption(option);
          else msg += '<div class="joinchat__option joinchat__option--' + option.type + ' ' + (option.class || '') + '" role="button" tabindex="0" data-option="' + n + '-' + i + '">' + option.text + '</div>';
        });
        this.addMessage(msg, 'joinchat__message--options');
        if (this.$validate) this.$validate();
      }
    },

    // Append user reply message
    reply: function (reply) {
      this.addMessage(reply, 'joinchat__message--reply');
    },

    // Scroll chat box to message position
    scrollTo: function ($msg, duration) {
      this.$scroll.animate({ scrollTop: $msg[0].offsetTop - this.$dialog[0].offsetTop }, duration || 400);
    },

    // Exec func after delay with joinchat_dialog as this
    delay: function (func, delay) {
      setTimeout(func.bind(this), delay || rand(400, 800));
    },

    // Capture option selected
    listenOption: function (event) {
      if ($(event.target).hasClass('joinchat__option--disabled')) return;
      if (event.type != 'keydown' || event.which == 13 || event.which == 32) {
        var number = $(event.currentTarget).data('option').split('-');
        var option = joinchat_steps[number[0]].options[number[1]];
        this.doOption(option);
      }
    },

    // Exec option by type
    doOption: function (option) {
      var func_name = 'doOption' + option.type.charAt(0).toUpperCase() + option.type.slice(1);
      this[func_name](option);
    },

    // Goto option
    doOptionGoto: function (option) {
      this.$last_msg.remove();
      if (option.text != '') this.reply(option.text);
      this.delay(function () { this.loadStep(option.value || (this.step_number + 1)); }, 500);
    },

    // Link option
    doOptionLink: function (option) {
      this.delay(function () { option.value.charAt(0) == '!' ? window.open(option.value.substr(1)) : window.location = option.value; }, 250);
    },

    doOptionPhone: function (option) {
      var input = $('#joinchat_phone').get(0);
      this.saved['telephone'] = has_iti ? window.joinchat_iti.getNumber(input) : $(input).val();
      input.readOnly = true;
      this.doOptionGoto(option);
    },

    doOptionInput: function (option) {
      joinchat_obj.$(option.field).prop('readOnly', true);
      this.saved[option.field.substr(10)] = option.action == 'save' ? joinchat_obj.$(option.field).val() : '';
      this.doOptionGoto(option);
    },

    doOptionChatfunnel: function (option) {
      joinchat_obj.$('.joinchat__form').find('input').prop('readOnly', true);
      if (option.action == 'save') {
        var phone = joinchat_obj.$('#joinchat_cf_phone').get(0);
        this.saved['chatfunnel'] = {
          web: joinchat_obj.$('#joinchat_cf_web').val().trim(),
          phone: has_iti ? window.joinchat_iti.getNumber(phone) : $(phone).val().trim(),
          email: joinchat_obj.$('#joinchat_cf_email').val().trim(),
        };
      } else {
        delete this.saved['chatfunnel'];
      }
      this.saveOnboard(option);
    },

    // Domain of ChatFunnel website (escaped)
    chatfunnelDomain: function () {
      var web = (this.saved['chatfunnel'] || {}).web || '';
      try { web = new URL(web).hostname.replace(/^www\./, ''); } catch (_) { }
      return $('<div>').text(web).html();
    },

    saveOnboard: function (option) {
      var that = this;
      this.$last_msg.remove();
      this.reply(option.text);
      this.loading();
      $.post(ajaxurl, { action: 'joinchat_onboard', nonce: joinchat_settings.nonce, data: this.saved }, null, 'json')
        .always(function () { that.$last_msg.remove(); })
        .done(function () { that.loadStep(that.step_number + (!!that.saved['chatfunnel'] ? 1 : 2)); })
        .fail(function () { that.loadStep(that.step_number + 3); });
    },

    addInput: function ($msg, msg) {
      if (!msg.includes('{INPUT')) return;

      if (msg.includes('{INPUT phone}')) {
        $msg.html(msg.replace('{INPUT phone}', '<input id="joinchat_phone" value="" type="text">'));
        $msg.css('z-index', 1); // Flag dropdown over option buttons.

        if (has_iti) {
          window.joinchat_iti.init($('#joinchat_phone')[0], null, {
            onChange: function (_, is_valid) { joinchat_obj.$('.joinchat__option--phone').toggleClass('joinchat__option--disabled', !is_valid); },
          });
        }
      } else if (msg.includes('{INPUT message}')) {
        $msg.html(msg.replace('{INPUT message}', '<textarea id="joinchat_message_send" name="joinchat[message_send]" rows="4" class="regular-text">' + joinchat_l10n.step_msg_value + '</textarea>'));
      } else if (msg.includes('{INPUT cta}')) {
        $msg.html(msg.replace('{INPUT cta}', '<textarea id="joinchat_message_text" name="joinchat[message_text]" rows="4" class="regular-text">' + joinchat_l10n.step_cta_value + '</textarea>'));
      } else if (msg.includes('{INPUT chatfunnel}')) {
        $msg.html(msg.replace('{INPUT chatfunnel}', '<div class="joinchat__form">' +
          '<div class="joinchat__field"><label for="joinchat_cf_web">' + joinchat_l10n.step_cf_web + '</label>' +
          '<input id="joinchat_cf_web" type="url" value="" maxlength="200" placeholder="https://"><small>' + joinchat_l10n.step_cf_web_help + '</small></div>' +
          '<div class="joinchat__field"><label for="joinchat_cf_phone">' + joinchat_l10n.step_cf_phone + '</label>' +
          '<input id="joinchat_cf_phone" type="text" value=""></div>' +
          '<div class="joinchat__field"><label for="joinchat_cf_email">' + joinchat_l10n.step_cf_email + '</label>' +
          '<input id="joinchat_cf_email" type="email" value="" maxlength="100" placeholder="' + joinchat_l10n.step_cf_email_ph + '"></div>' +
          '<div class="joinchat__optin"><input type="checkbox" id="joinchat_cf_optin"><label for="joinchat_cf_optin">' + joinchat_l10n.step_cf_terms + '</label></div>' +
          '<div class="joinchat__value">' + joinchat_l10n.step_cf_value + '</div>' +
          '</div>'));
        $msg.css('z-index', 1); // Flag dropdown over option buttons.

        // Set values as properties (no HTML escaping issues)
        $msg.find('#joinchat_cf_web').val(joinchat_settings.home_url);
        $msg.find('#joinchat_cf_phone').val(this.saved['telephone'] || '');
        $msg.find('#joinchat_cf_email').val(joinchat_settings.user_email);

        var phone_valid = !has_iti;
        var validate = function () {
          var web = $msg.find('#joinchat_cf_web').get(0);
          var email = $msg.find('#joinchat_cf_email').get(0);
          var phone = $msg.find('#joinchat_cf_phone').get(0);
          var is_valid = web.value.trim() != '' && web.checkValidity() &&
            email.value.trim() != '' && email.checkValidity() &&
            phone.value.trim() != '' && phone_valid &&
            $msg.find('#joinchat_cf_optin').get(0).checked;
          joinchat_obj.$('.joinchat__option--accept').toggleClass('joinchat__option--disabled', !is_valid);
        };

        if (has_iti) {
          window.joinchat_iti.init($msg.find('#joinchat_cf_phone')[0], { hiddenInputName: 'joinchat_cf_phone' }, {
            syncHiddenInput: false,
            onChange: function (_, is_valid) { phone_valid = is_valid; validate(); },
          });
        }

        $msg.find('input').on('input change', validate);
        this.$validate = validate; // Validate when options are added
        return; // Don't autofocus: the form is long and prefilled
      }

      $msg.find('input,textarea').get(0).focus();
    }
  };

  var joinchat_steps = [
    {
      'content': [
        joinchat_l10n.step_hi,
        '<img src="' + joinchat_settings.img_base + 'onboard-01.webp" alt="">'
      ],
      'options': [
        {
          'type': 'goto',
          'text': joinchat_l10n.step_hi_next,
        },
      ]
    },
    {
      'content': [
        joinchat_l10n.step_phone + ':<br>{INPUT phone}',
      ],
      'options': [
        {
          'type': 'phone',
          'class': 'joinchat__option--disabled',
          'text': joinchat_l10n.step_phone_next,
        },
      ]
    },
    {
      'content': [
        joinchat_l10n.step_msg,
        '<img src="' + joinchat_settings.img_base + 'onboard-02.webp" alt="">',
        joinchat_l10n.step_msg_field + ':<br>{INPUT message}'
      ],
      'options': [
        {
          'type': 'input',
          'text': joinchat_l10n.step_msg_yes,
          'field': '#joinchat_message_send',
          'action': 'save',
        },
        {
          'type': 'input',
          'text': joinchat_l10n.step_msg_no,
          'class': 'joinchat__option--skip',
          'field': '#joinchat_message_send',
          'action': 'empty',
        }
      ]
    },
    {
      'content': [
        joinchat_l10n.step_cta,
        '<img src="' + joinchat_settings.img_base + 'onboard-03.webp" alt="">',
        joinchat_l10n.step_cta_field + ':<br>{INPUT cta}',
      ],
      'options': [
        {
          'type': 'input',
          'text': joinchat_l10n.step_cta_yes,
          'field': '#joinchat_message_text',
          'action': 'save',
        },
        {
          'type': 'input',
          'text': joinchat_l10n.step_cta_no,
          'class': 'joinchat__option--skip',
          'field': '#joinchat_message_text',
          'action': 'empty',
        }
      ]
    },
    {
      'content': [
        joinchat_l10n.step_cf_intro,
        joinchat_l10n.step_cf_pitch,
        '<div class="joinchat__media"><video src="' + joinchat_settings.img_base + 'onboard-ducati.mp4" width="800" height="472" autoplay loop muted playsinline></video></div>' +
        '<div class="joinchat__caption">' + joinchat_l10n.step_cf_caption + '</div>',
        '<strong>' + joinchat_l10n.step_cf_form + '</strong>{INPUT chatfunnel}',
      ],
      'options': [
        {
          'type': 'chatfunnel',
          'text': joinchat_l10n.step_cf_no,
          'class': 'joinchat__option--skip',
          'action': 'skip',
        },
        {
          'type': 'chatfunnel',
          'class': 'joinchat__option--accept joinchat__option--disabled',
          'text': joinchat_l10n.step_cf_yes,
          'action': 'save',
        },
      ]
    },
    {
      'content': [
        function () { return joinchat_l10n.step_cf_done.replace('%s', this.chatfunnelDomain()); },
        joinchat_l10n.step_cf_when,
        '<img src="' + joinchat_settings.img_base + 'onboard-05.webp" alt="">',
      ],
      'options': [
        {
          'type': 'link',
          'text': joinchat_l10n.step_settings,
          'class': 'joinchat__option--secondary',
          'value': joinchat_settings.settings_url,
        },
        {
          'type': 'link',
          'text': joinchat_l10n.step_view,
          'value': '!' + joinchat_settings.home_url,
        },
      ]
    },
    {
      'content': [
        joinchat_l10n.step_success,
        '<img src="' + joinchat_settings.img_base + 'onboard-05.webp" alt="">',
      ],
      'note': joinchat_l10n.step_cf_later,
      'options': [
        {
          'type': 'link',
          'text': joinchat_l10n.step_settings,
          'class': 'joinchat__option--secondary',
          'value': joinchat_settings.settings_url,
        },
        {
          'type': 'link',
          'text': joinchat_l10n.step_view,
          'value': '!' + joinchat_settings.home_url,
        },
      ]
    },
    {
      'content': [
        joinchat_l10n.step_fail,
      ],
      'options': [
        {
          'type': 'link',
          'text': joinchat_l10n.step_settings,
          'value': joinchat_settings.settings_url,
        },
      ]
    }
  ];

  // Start.
  $(function () {
    joinchat_obj.$div = $('#joinchat_onboard');
    joinchat_dialog.init();
    setTimeout(function () { joinchat_dialog.startDialog(); }, 700);
  });

}(jQuery, window));
